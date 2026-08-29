<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function payouts()
    {
        $payouts = Transaction::where('type', 'payout')
            ->where('status', 'pending')
            ->with('user')
            ->latest()
            ->get();

        return response()->json($payouts);
    }

    public function approvePayout(Transaction $transaction)
    {
        if ($transaction->type !== 'payout' || $transaction->status !== 'pending') {
            return response()->json(['message' => __('messages.payout_not_available_for_approval')], 400);
        }

        DB::transaction(function () use ($transaction) {
            $user = $transaction->user;
            $balanceBefore = (float) $user->balance;
            $amountToDeduct = abs((float) $transaction->amount);

            $user->decrement('balance', $amountToDeduct);

            $transaction->update([
                'status'         => 'completed',
                'balance_before' => $balanceBefore,
                'balance_after'  => (float) $user->fresh()->balance,
            ]);
        });

        return response()->json(['message' => __('messages.payout_approved')]);
    }

    public function rejectPayout(Transaction $transaction)
    {
        if ($transaction->type !== 'payout' || $transaction->status !== 'pending') {
            return response()->json(['message' => __('messages.payout_not_available_for_rejection')], 400);
        }

        $transaction->update(['status' => 'rejected']);

        return response()->json(['message' => __('messages.payout_rejected')]);
    }

    public function report()
    {
        $totalEarnings    = (float) Transaction::where('type', 'earning')->sum('amount');
        $totalFees        = (float) Transaction::where('type', 'fee')->sum('amount');
        $pendingPayouts   = (float) Transaction::where('type', 'payout')->where('status', 'pending')->sum('amount');
        $completedPayouts = (float) Transaction::where('type', 'payout')->where('status', 'completed')->sum('amount');

        return response()->json([
            'total_earnings'   => $totalEarnings,
            'total_fees'       => abs($totalFees),
            'pending_payouts'  => abs($pendingPayouts),
            'completed_payouts'=> abs($completedPayouts),
        ]);
    }
}