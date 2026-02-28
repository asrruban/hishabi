<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();

        $accounts = Account::where('user_id', $user->id)
            ->where('visible', true)
            ->orderBy('order_index')
            ->get();

        $monthlyExpenses = Transaction::where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyIncome = Transaction::where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $recentTransactions = Transaction::where('user_id', $user->id)
            ->with(['category', 'account', 'tags'])
            ->orderByDesc('transaction_date')
            ->limit(10)
            ->get();

        $totalAssets = Account::where('user_id', $user->id)
            ->where('include_in_net_worth', true)
            ->where('visible', true)
            ->whereIn('type', ['cash', 'checking', 'savings', 'investment', 'virtual'])
            ->sum('balance');

        $totalLiabilities = Account::where('user_id', $user->id)
            ->where('include_in_net_worth', true)
            ->where('visible', true)
            ->whereIn('type', ['credit_card', 'debt'])
            ->sum('balance');

        return Inertia::render('Dashboard', [
            'accounts' => $accounts,
            'monthly_expenses' => $monthlyExpenses,
            'monthly_income' => $monthlyIncome,
            'net_income' => $monthlyIncome - $monthlyExpenses,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'net_worth' => $totalAssets - $totalLiabilities,
            'recent_transactions' => $recentTransactions,
        ]);
    }
}
