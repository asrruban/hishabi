<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionTag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo user
        $user = User::create([
            'username' => 'demo',
            'nickname' => 'Demo User',
            'email' => 'demo@hishabi.local',
            'password' => bcrypt('demo123'),
            'default_currency' => 'USD',
            'timezone' => 'America/New_York',
            'avatar_color' => '#009688',
        ]);

        // Accounts
        $cash = Account::create(['user_id' => $user->id, 'name' => 'Cash Wallet', 'type' => 'cash', 'color' => '#4caf50', 'currency' => 'USD', 'opening_balance' => 500, 'balance' => 500]);
        $checking = Account::create(['user_id' => $user->id, 'name' => 'Main Checking', 'type' => 'checking', 'color' => '#2196f3', 'currency' => 'USD', 'opening_balance' => 5000, 'balance' => 5000]);
        $savings = Account::create(['user_id' => $user->id, 'name' => 'Savings', 'type' => 'savings', 'color' => '#009688', 'currency' => 'USD', 'opening_balance' => 15000, 'balance' => 15000]);
        $credit = Account::create(['user_id' => $user->id, 'name' => 'Credit Card', 'type' => 'credit_card', 'color' => '#f44336', 'currency' => 'USD', 'opening_balance' => -800, 'balance' => -800, 'include_in_net_worth' => true]);

        // Expense categories
        $food = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Food & Dining', 'type' => 'expense', 'color' => '#ff9800', 'icon' => 'mdi-food']);
        TransactionCategory::create(['user_id' => $user->id, 'parent_id' => $food->id, 'name' => 'Restaurants', 'type' => 'expense', 'color' => '#ffb74d']);
        TransactionCategory::create(['user_id' => $user->id, 'parent_id' => $food->id, 'name' => 'Groceries', 'type' => 'expense', 'color' => '#ffa726']);

        $transport = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Transportation', 'type' => 'expense', 'color' => '#2196f3', 'icon' => 'mdi-car']);
        TransactionCategory::create(['user_id' => $user->id, 'parent_id' => $transport->id, 'name' => 'Gas', 'type' => 'expense', 'color' => '#42a5f5']);
        TransactionCategory::create(['user_id' => $user->id, 'parent_id' => $transport->id, 'name' => 'Uber/Taxi', 'type' => 'expense', 'color' => '#1e88e5']);

        $housing = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Housing', 'type' => 'expense', 'color' => '#9c27b0', 'icon' => 'mdi-home']);
        $entertainment = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Entertainment', 'type' => 'expense', 'color' => '#e91e63', 'icon' => 'mdi-movie']);
        $health = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Health', 'type' => 'expense', 'color' => '#4caf50', 'icon' => 'mdi-heart']);
        $shopping = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Shopping', 'type' => 'expense', 'color' => '#f44336', 'icon' => 'mdi-shopping']);

        // Income categories
        $salary = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Salary', 'type' => 'income', 'color' => '#4caf50', 'icon' => 'mdi-briefcase']);
        $freelance = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Freelance', 'type' => 'income', 'color' => '#009688', 'icon' => 'mdi-laptop']);
        $investment_inc = TransactionCategory::create(['user_id' => $user->id, 'name' => 'Investment Returns', 'type' => 'income', 'color' => '#2196f3', 'icon' => 'mdi-trending-up']);

        // Transfer category
        TransactionCategory::create(['user_id' => $user->id, 'name' => 'Account Transfer', 'type' => 'transfer', 'color' => '#607d8b', 'icon' => 'mdi-swap-horizontal']);

        // Tags
        $tags = [];
        foreach (['work', 'personal', 'family', 'travel', 'online'] as $tagName) {
            $tags[$tagName] = TransactionTag::create(['user_id' => $user->id, 'name' => $tagName]);
        }

        // Generate 3 months of transactions
        $now = Carbon::now();
        $expenseCats = [$food, $transport, $housing, $entertainment, $health, $shopping];
        $incomeAccounts = [$checking, $savings];

        for ($i = 0; $i < 3; $i++) {
            $monthStart = $now->copy()->subMonths($i)->startOfMonth();

            // Monthly salary
            $tx = Transaction::create([
                'user_id' => $user->id, 'type' => 'income',
                'category_id' => $salary->id, 'account_id' => $checking->id,
                'amount' => 5500, 'transaction_date' => $monthStart->copy()->addDays(1),
                'comment' => 'Monthly salary',
            ]);
            $checking->increment('balance', 5500);

            // Rent
            Transaction::create([
                'user_id' => $user->id, 'type' => 'expense',
                'category_id' => $housing->id, 'account_id' => $checking->id,
                'amount' => 1500, 'transaction_date' => $monthStart->copy()->addDays(2),
                'comment' => 'Monthly rent',
            ]);
            $checking->decrement('balance', 1500);

            // Random expenses
            $expenseData = [
                [$food, 45, 'Dinner out'], [$food, 120, 'Weekly groceries'],
                [$transport, 60, 'Gas'], [$transport, 25, 'Uber'],
                [$entertainment, 15, 'Netflix'], [$shopping, 89, 'Amazon order'],
                [$health, 30, 'Pharmacy'], [$food, 35, 'Lunch'],
            ];

            foreach ($expenseData as [$cat, $amount, $comment]) {
                $day = rand(3, 28);
                Transaction::create([
                    'user_id' => $user->id, 'type' => 'expense',
                    'category_id' => $cat->id, 'account_id' => rand(0, 1) ? $checking->id : $cash->id,
                    'amount' => $amount, 'transaction_date' => $monthStart->copy()->addDays($day),
                    'comment' => $comment,
                ]);
                $checking->decrement('balance', $amount * 0.7);
                $cash->decrement('balance', $amount * 0.3);
            }
        }

        // Refresh balances
        $checking->refresh(); $savings->refresh(); $cash->refresh();
    }
}
