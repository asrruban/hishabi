<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Account;
use App\Models\TransactionCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StatisticsController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $year = $request->get('year', now()->year);
        $month = $request->get('month', now()->month);

        // Monthly breakdown for current year
        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::create($year, $m, 1)->startOfMonth();
            $end = Carbon::create($year, $m, 1)->endOfMonth();

            $monthlyData[] = [
                'month' => $m,
                'expense' => Transaction::where('user_id', $user->id)
                    ->where('type', 'expense')
                    ->whereBetween('transaction_date', [$start, $end])
                    ->sum('amount'),
                'income' => Transaction::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->whereBetween('transaction_date', [$start, $end])
                    ->sum('amount'),
            ];
        }

        // Category breakdown for selected month
        $startOfMonth = Carbon::create($year, $month, 1)->startOfMonth();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth();

        $categoryExpenses = Transaction::where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->with('category')
            ->select('category_id', DB::raw('SUM(amount) as total'))
            ->groupBy('category_id')
            ->get();

        $categoryIncome = Transaction::where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->with('category')
            ->select('category_id', DB::raw('SUM(amount) as total'))
            ->groupBy('category_id')
            ->get();

        return Inertia::render('Statistics/Index', [
            'monthly_data' => $monthlyData,
            'category_expenses' => $categoryExpenses,
            'category_income' => $categoryIncome,
            'year' => (int)$year,
            'month' => (int)$month,
        ]);
    }
}
