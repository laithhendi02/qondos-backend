<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Models\Bid;
use Illuminate\Support\Facades\Validator;

class TechnicianOrderController extends Controller
{
    /**
     * عرض الطلبات الجديدة المناسبة للفني
     * GET /api/technician/orders/new
     */
    public function newOrders(Request $request)
    {
        $user = $request->user();
        $techProfile = $user->technicianProfile;

        if (!$techProfile) {
            return response()->json(['message' => __('messages.incomplete_profile')], 400);
        }

        $techSubCategoryId = $techProfile->sub_category_id;

        $techLat = $user->location['lat'] ?? null;
        $techLng = $user->location['lng'] ?? null;

        if (!$techLat || !$techLng) {
            return response()->json(['message' => __('messages.location_required')], 400);
        }

        // التحقق من الحد الأعلى للديون
        $maxDebt = (float) \App\Models\Setting::get('max_debt_limit', 500);
        if ($user->balance < 0 && abs($user->balance) >= $maxDebt) {
            return response()->json(['message' => __('messages.debt_limit_exceeded')], 403);
        }

        $maxDistanceKm = (float) \App\Models\Setting::get('max_distance_km', 50);

        $orders = Order::where('status', 'pending_technician')
            ->where('type', 'maintenance')
            ->whereHas('service', function ($query) use ($techSubCategoryId) {
                $query->where('type', 'maintenance')
                      ->where('parent_id', $techSubCategoryId);
            })
            ->with(['customer', 'service', 'images'])
            ->get();

        $filtered = $orders->map(function ($order) use ($techLat, $techLng) {
            $custLat = $order->customer->location['lat'] ?? null;
            $custLng = $order->customer->location['lng'] ?? null;
            if ($custLat && $custLng) {
                $order->distance_km = $this->haversineDistance($techLat, $techLng, $custLat, $custLng);
            } else {
                $order->distance_km = null;
            }
            $order->customer->makeHidden(['email', 'language', 'location']);
            return $order;
        })->filter(function ($order) use ($maxDistanceKm) {
            return $order->distance_km !== null && $order->distance_km <= $maxDistanceKm;
        })->values();

        return response()->json($filtered);
    }

    /**
     * قبول طلب من قبل الفني
     * POST /api/technician/orders/{order}/accept
     */
    public function accept(Request $request, Order $order)
    {
        $user = $request->user();

        // فحص الديون
        $maxDebt = (float) \App\Models\Setting::get('max_debt_limit', 500);
        if ($user->balance < 0 && abs($user->balance) >= $maxDebt) {
            return response()->json(['message' => __('messages.pay_debt_to_accept')], 403);
        }

        if ($order->status !== 'pending_technician') {
            return response()->json(['message' => __('messages.order_not_available')], 400);
        }

        $updated = Order::where('id', $order->id)
            ->where('status', 'pending_technician')
            ->update([
                'technician_id' => $user->id,
                'status'        => 'pending_customer'
            ]);

        if (!$updated) {
            return response()->json(['message' => __('messages.order_already_taken')], 409);
        }

        $order->refresh();
        $order->load(['customer', 'service', 'images']);

        return response()->json([
            'success' => true,
            'message' => __('messages.order_accepted'),
            'order'   => $order
        ]);
    }

    /**
     * إكمال الطلب من قبل الفني
     * POST /api/technician/orders/{order}/complete
     */
    public function complete(Request $request, Order $order)
    {
        $user = $request->user();

        if ($order->technician_id !== $user->id) {
            return response()->json(['message' => __('messages.unauthorized')], 403);
        }

        if ($order->status !== 'in_progress') {
            return response()->json(['message' => __('messages.order_not_in_progress')], 400);
        }

        $order->status = 'waiting_customer_confirmation';
        $order->save();

        return response()->json(['message' => __('messages.order_sent_to_customer')]);
    }

    /**
     * عرض الطلبات الخاصة المفتوحة للفني
     * GET /api/technician/special-orders
     */
    public function specialOrders(Request $request)
    {
        $user = $request->user();
        $techProfile = $user->technicianProfile;

        if (!$techProfile) {
            return response()->json(['message' => __('messages.incomplete_profile')], 400);
        }

        $techLat = $user->location['lat'] ?? null;
        $techLng = $user->location['lng'] ?? null;

        if (!$techLat || !$techLng) {
            return response()->json(['message' => __('messages.location_required')], 400);
        }

        $maxDebt = (float) \App\Models\Setting::get('max_debt_limit', 500);
        if ($user->balance < 0 && abs($user->balance) >= $maxDebt) {
            return response()->json(['message' => __('messages.debt_limit_exceeded')], 403);
        }

        $maxDistanceKm = (float) \App\Models\Setting::get('max_distance_km', 50);

        $orders = Order::where('type', 'special')
            ->where('status', 'open')
            ->with(['customer', 'images'])
            ->get();

        $filtered = $orders->map(function ($order) use ($techLat, $techLng) {
            $custLat = $order->customer->location['lat'] ?? null;
            $custLng = $order->customer->location['lng'] ?? null;

            if ($custLat && $custLng) {
                $order->distance_km = $this->haversineDistance($techLat, $techLng, $custLat, $custLng);
            } else {
                $order->distance_km = null;
            }

            $order->customer->makeHidden(['email', 'language', 'location']);
            return $order;
        })->filter(function ($order) use ($maxDistanceKm) {
            return $order->distance_km !== null && $order->distance_km <= $maxDistanceKm;
        })->values();

        return response()->json($filtered);
    }

    /**
     * إرسال عرض سعر من الفني على طلب خاص
     * POST /api/technician/special-orders/{order}/bid
     */
    public function placeBid(Request $request, Order $order)
    {
        $user = $request->user();

        $maxDebt = (float) \App\Models\Setting::get('max_debt_limit', 500);
        if ($user->balance < 0 && abs($user->balance) >= $maxDebt) {
            return response()->json(['message' => __('messages.pay_debt_to_bid')], 403);
        }

        if ($order->type !== 'special' || $order->status !== 'open') {
            return response()->json(['message' => __('messages.order_not_available_for_bids')], 400);
        }

        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $already = Bid::where('order_id', $order->id)
            ->where('technician_id', $user->id)
            ->exists();

        if ($already) {
            return response()->json(['message' => __('messages.bid_already_placed')], 400);
        }

        $bid = Bid::create([
            'order_id'      => $order->id,
            'technician_id' => $user->id,
            'amount'        => $request->amount,
        ]);

        return response()->json([
            'success' => true,
            'message' => __('messages.bid_placed'),
            'bid'     => $bid,
        ], 201);
    }

    private function haversineDistance($lat1, $lng1, $lat2, $lng2)
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng/2) * sin($dLng/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return round($earthRadius * $c, 2);
    }
}