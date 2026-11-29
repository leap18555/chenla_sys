<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\Loan;
use App\Models\Repayment;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * List recent repayment and deposit transactions.
     */
    public function index(Request $request)
    {
        $repayments = Repayment::with('loan.customer')->latest('payment_date')->limit(50)->get();
        $deposits = Deposit::with('customer')->latest()->limit(50)->get();
        $activeLoansCount = Loan::whereIn('status', ['Active', 'active'])->count();

        if ($this->isApiRequest($request)) {
            return $this->apiSuccess([
                'repayments'         => $repayments,
                'deposits'           => $deposits,
                'active_loans_count' => $activeLoansCount,
            ], 'Transactions retrieved successfully.');
        }

        return view('repayments.index', [
            'repayments'       => $repayments,
            'deposits'         => $deposits,
            'activeLoansCount' => $activeLoansCount,
        ]);
    }
}
