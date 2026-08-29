<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Bid;
use App\Models\Transaction;

class OrderController extends Controller
{
    /**
     * إنشاء طلب صيانة جديد
     * POST /api/customer/orders
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id'     => 'required|exists:services,id',
            'visit_time'     => 'required|in:immediate,scheduled',
            'scheduled_at'   => 'required_if:visit_time,scheduled|date|after:now',
            'comment'        => 'nullable|string',
            'images'         => 'nullable|array',
            'images.*'       => 'image|mimes:jpg,jpeg,png|max:2048',
            'payment_method' => 'required|in:cash,online',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $service = Service::findOrFail($request->service_id);
        if ($service->type !== 'maintenance') {
            return response()->json(['message' => __('messages.not_maintenance_service')], 400);
        }

        $appFeePercent = (float) \App\Models\Setting::get('maintenance_fee_percent', 15);
        $total = (float) $service->price;
        $appFee = round($total * $appFeePercent / 100, 2);
        $techAmount = $total - $appFee;

        // التحقق من الرصيد للدفع الإلكتروني
        if ($request->payment_method === 'online') {
            if ((float) $request->user()->balance < $total) {
                return response()->json(['message' => __('messages.insufficient_balance')], 400);
            }
        }

        $order = Order::create([
            'customer_id'      => $request->user()->id,
            'service_id'       => $service->id,
            'type'             => 'maintenance',
            'visit_time'       => $request->visit_time,
            'scheduled_at'     => $request->scheduled_at,
            'comment'          => $request->comment,
            'payment_method'   => $request->payment_method,
            'total_amount'     => $total,
            'app_fee'          => $appFee,
            'technician_amount'=> $techAmount,
            'status'           => 'pending_technician',
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('order_images', 'public');
                $order->images()->create(['image_path' => $path]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('messages.order_created'),
            'order'   => $order->load('images')
        ], 201);
    }

    /**
     * عرض طلبات العميل
     * GET /api/customer/orders
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = $user->orders()
            ->with(['service', 'images'])
            ->latest()
            ->get();

        $orders->transform(function ($order) use ($user) {
            if ($order->technician_id) {
                $tech = \App\Models\User::select('id', 'name', 'phone', 'location')
                    ->with(['technicianProfile' => function ($q) {
                        $q->select('user_id', 'average_rating', 'reviews_count');
                    }])
                    ->find($order->technician_id);

                if ($tech) {
                    $techProfile = $tech->technicianProfile;
                    $distance = null;
                    if ($user->location && $tech->location) {
                        $distance = $this->haversine(
                            $user->location['lat'],
                            $user->location['lng'],
                            $tech->location['lat'],
                            $tech->location['lng']
                        );
                    }

                    $order->technician_data = [
                        'id'            => $tech->id,
                        'name'          => $tech->name,
                        'phone'         => $tech->phone,
                        'profile_image' => $techProfile ? $techProfile->getFirstMediaUrl('avatar') : null,
                        'rating'        => $techProfile->average_rating ?? 0,
                        'reviews_count' => $techProfile->reviews_count ?? 0,
                        'distance_km'   => $distance,
                    ];
                }
            }

            $order->makeHidden(['technician_id']);
            return $order;
        });

        return response()->json($orders);
    }

    /**
     * موافقة العميل على الفني أو رفضه
     * POST /api/customer/orders/{order}/confirm-technician
     */
    public function confirmTechnician(Request $request, Order $order)
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['message' => __('messages.unauthorized')], 403);
        }

        if ($order->status !== 'pending_customer') {
            return response()->json(['message' => __('messages.order_not_pending_customer')], 400);
        }

        $validator = Validator::make($request->all(), [
            'action' => 'required|in:accept,reject',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $action = $request->input('action');

        if ($action === 'accept') {
            $order->status = 'in_progress';
            $order->save();
            return response()->json(['message' => __('messages.technician_confirmed')]);
        }

        if ($action === 'reject') {
            $order->status = 'rejected';
            $order->technician_id = null;
            $order->save();
            return response()->json(['message' => __('messages.technician_rejected')]);
        }
    }

    /**
     * تأكيد العميل لإكمال الطلب وإضافة تقييم
     * POST /api/customer/orders/{order}/confirm-completion
     */
    public function confirmCompletion(Request $request, Order $order)
    {
        $user = $request->user();

        if ($order->customer_id !== $user->id) {
            return response()->json(['message' => __('messages.unauthorized')], 403);
        }
        if ($order->status !== 'waiting_customer_confirmation') {
            return response()->json(['message' => __('messages.order_not_waiting_confirmation')], 400);
        }

        $validator = Validator::make($request->all(), [
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // إنشاء التقييم
        \App\Models\Review::create([
            'order_id'    => $order->id,
            'reviewer_id' => $order->customer_id,
            'reviewee_id' => $order->technician_id,
            'rating'      => $request->rating,
            'comment'     => $request->comment,
        ]);

        // المنطق المالي
        $total      = (float) $order->total_amount;
        $appFee     = (float) $order->app_fee;
        $techNet    = (float) $order->technician_amount;
        $method     = $order->payment_method;

        $customer   = $order->customer;
        $technician = $order->technician;

        if ($method === 'online') {
            if ((float) $customer->balance < $total) {
                return response()->json(['message' => __('messages.insufficient_balance')], 400);
            }

            // خصم من العميل
            $custBefore = (float) $customer->balance;
            $customer->decrement('balance', $total);
            Transaction::create([
                'user_id'        => $customer->id,
                'type'           => 'payment',
                'amount'         => -$total,
                'balance_before' => $custBefore,
                'balance_after'  => (float) $customer->fresh()->balance,
                'description'    => "دفع الطلب #{$order->id}",
                'reference_type' => Order::class,
                'reference_id'   => $order->id,
            ]);

            // إضافة صافي الفني
            $techBefore = (float) $technician->balance;
            $technician->increment('balance', $techNet);
            Transaction::create([
                'user_id'        => $technician->id,
                'type'           => 'earning',
                'amount'         => $techNet,
                'balance_before' => $techBefore,
                'balance_after'  => (float) $technician->fresh()->balance,
                'description'    => "ربح الطلب #{$order->id}",
                'reference_type' => Order::class,
                'reference_id'   => $order->id,
            ]);

            // خصم العمولة من الفني
            $techAfterEarning = (float) $technician->fresh()->balance;
            $technician->decrement('balance', $appFee);
            Transaction::create([
                'user_id'        => $technician->id,
                'type'           => 'fee',
                'amount'         => -$appFee,
                'balance_before' => $techAfterEarning,
                'balance_after'  => (float) $technician->fresh()->balance,
                'description'    => "عمولة التطبيق للطلب #{$order->id}",
                'reference_type' => Order::class,
                'reference_id'   => $order->id,
            ]);

        } else { // cash
            // إضافة صافي الفني
            $techBefore = (float) $technician->balance;
            $technician->increment('balance', $techNet);
            Transaction::create([
                'user_id'        => $technician->id,
                'type'           => 'earning',
                'amount'         => $techNet,
                'balance_before' => $techBefore,
                'balance_after'  => (float) $technician->fresh()->balance,
                'description'    => "ربح نقدي للطلب #{$order->id}",
                'reference_type' => Order::class,
                'reference_id'   => $order->id,
            ]);

            // خصم العمولة من الفني
            $techAfterEarning = (float) $technician->fresh()->balance;
            $technician->decrement('balance', $appFee);
            Transaction::create([
                'user_id'        => $technician->id,
                'type'           => 'fee',
                'amount'         => -$appFee,
                'balance_before' => $techAfterEarning,
                'balance_after'  => (float) $technician->fresh()->balance,
                'description'    => "عمولة التطبيق للطلب #{$order->id} (نقدي)",
                'reference_type' => Order::class,
                'reference_id'   => $order->id,
            ]);
        }

        // تحديث حالة الطلب
        $order->status = 'completed';
        $order->save();

        return response()->json(['message' => __('messages.completion_confirmed')]);
    }

    /**
     * إنشاء طلب خدمة خاصة
     * POST /api/customer/special-orders
     */
    public function storeSpecial(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'visit_time'     => 'required|in:immediate,scheduled',
            'scheduled_at'   => 'required_if:visit_time,scheduled|date|after:now',
            'comment'        => 'required|string|max:1000',
            'images'         => 'nullable|array',
            'images.*'       => 'image|mimes:jpg,jpeg,png|max:2048',
            'payment_method' => 'required|in:cash,online',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $order = Order::create([
            'customer_id'    => $request->user()->id,
            'type'           => 'special',
            'visit_time'     => $request->visit_time,
            'scheduled_at'   => $request->scheduled_at,
            'comment'        => $request->comment,
            'payment_method' => $request->payment_method,
            'status'         => 'open',
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $img) {
                $path = $img->store('order_images', 'public');
                $order->images()->create(['image_path' => $path]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('messages.special_order_created'),
            'order'   => $order->load('images'),
        ], 201);
    }

    /**
     * عرض العروض المقدمة على طلب خاص
     * GET /api/customer/special-orders/{order}/bids
     */
    public function showBids(Order $order)
    {
        $user = request()->user();

        if ($order->customer_id !== $user->id) {
            return response()->json(['message' => __('messages.unauthorized')], 403);
        }

        $bids = $order->bids()
            ->where('status', 'pending')
            ->with(['technician' => function ($q) {
                $q->select('id', 'name', 'phone', 'location')
                    ->with(['technicianProfile' => function ($q) {
                        $q->select('user_id', 'average_rating', 'reviews_count');
                    }]);
            }])
            ->get();

        $bids->transform(function ($bid) {
            $tech = $bid->technician;

            $bid->technician_data = [
                'id'            => $tech->id,
                'name'          => $tech->name,
                'phone'         => $tech->phone,
                'profile_image' => $tech->technicianProfile
                    ? $tech->technicianProfile->getFirstMediaUrl('avatar')
                    : null,
                'rating'        => $tech->technicianProfile->average_rating ?? 0,
                'reviews_count' => $tech->technicianProfile->reviews_count ?? 0,
            ];

            unset($bid->technician);
            return $bid;
        });

        return response()->json($bids);
    }

    /**
     * قبول أو رفض عرض
     * POST /api/customer/bids/{bid}/decision
     */
    public function decisionBid(Request $request, Bid $bid)
    {
        $user = $request->user();

        if ($bid->order->customer_id !== $user->id) {
            return response()->json(['message' => __('messages.unauthorized')], 403);
        }
        if ($bid->order->status !== 'open') {
            return response()->json(['message' => __('messages.order_not_open')], 400);
        }
        if ($bid->status !== 'pending') {
            return response()->json(['message' => __('messages.bid_not_pending')], 400);
        }

        $validator = Validator::make($request->all(), [
            'action' => 'required|in:accept,reject',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $action = $request->action;
        $order  = $bid->order;

        // التحقق من الرصيد إذا كان الدفع إلكتروني
        if ($action === 'accept' && $order->payment_method === 'online') {
            if ((float) $user->balance < (float) $bid->amount) {
                return response()->json(['message' => __('messages.insufficient_balance')], 400);
            }
        }

        if ($action === 'accept') {
            $appFeePercent = (float) \App\Models\Setting::get('special_fee_percent', 15);
            $total   = (float) $bid->amount;
            $appFee  = round($total * $appFeePercent / 100, 2);
            $techAmt = $total - $appFee;

            $order->technician_id     = $bid->technician_id;
            $order->total_amount      = $total;
            $order->app_fee           = $appFee;
            $order->technician_amount = $techAmt;
            $order->status            = 'in_progress';
            $order->save();

            $bid->status = 'accepted';
            $bid->save();

            Bid::where('order_id', $order->id)
                ->where('id', '!=', $bid->id)
                ->update(['status' => 'rejected']);

            return response()->json(['message' => __('messages.bid_accepted')]);
        }

        $bid->status = 'rejected';
        $bid->save();

        return response()->json(['message' => __('messages.bid_rejected')]);
    }

    /**
     * حساب المسافة بين إحداثيتين
     */
    private function haversine($lat1, $lng1, $lat2, $lng2)
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 2);
    }
}