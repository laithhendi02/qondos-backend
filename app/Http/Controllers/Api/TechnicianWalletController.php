<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TechnicianWalletController extends Controller
{
    /**
     * عرض المحفظة المالية للفني
     * GET /api/technician/wallet
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $balance = $user->balance; // الرصيد الحالي

        // المبالغ المكتسبة (إجمالي الأرباح قبل العمولة)
        $earned = Transaction::where('user_id', $user->id)
            ->where('type', 'earning')
            ->sum('amount');

        // المبالغ المطلوب سدادها (العمولات المستحقة)
        $fees = Transaction::where('user_id', $user->id)
            ->where('type', 'fee')
            ->sum('amount'); // ستكون سالبة عادةً

        $toSettle = abs($fees); // نحولها لموجب للعرض

        // يمكن إضافة آخر 5 معاملات
        $recentTransactions = Transaction::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'balance'              => $balance,
            'earned'               => $earned,           // المكتسبة
            'to_settle'            => $toSettle,          // المطلوب سدادها
            'recent_transactions'  => $recentTransactions,
        ]);
    }

    //طلب الفني تحويل مستحقاته
  public function payoutRequest(Request $request)
  {
    $user = $request->user();

    $validator = Validator::make($request->all(), [
        'amount' => 'required|numeric|min:1|max:' . $user->balance,
        'receipt_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    // رفع صورة الإيصال
    $path = $request->file('receipt_image')->store('receipts', 'public');

    // إنشاء معاملة بنوع payout وحالة pending
    $transaction = Transaction::create([
        'user_id'        => $user->id,
        'type'           => 'payout',
        'amount'         => -$request->amount, // سالب لأنه سيخصم من الرصيد
        'balance_before' => $user->balance,
        'balance_after'  => $user->balance - $request->amount, // سيخصم عند الموافقة
        'description'    => 'طلب تحويل',
        'receipt_image'  => $path,
        'status'         => 'pending', // ينتظر موافقة الإدارة
    ]);

    // لا نخصم الرصيد فوراً، بل ننتظر موافقة الإدارة (سنقوم بذلك في لوحة التحكم لاحقاً)

    return response()->json([
        'success' => true,
        'message' => __('messages.payout_requested'),
        'transaction' => $transaction,
    ], 201);
  }






}