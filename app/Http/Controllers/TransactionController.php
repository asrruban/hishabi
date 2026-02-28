<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionTag;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::where('user_id', Auth::id())
            ->with(['category', 'account', 'toAccount', 'tags'])
            ->orderByDesc('transaction_date');

        if ($request->type) {
            $query->where('type', $request->type);
        }
        if ($request->account_id) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->date_from) {
            $query->where('transaction_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('transaction_date', '<=', $request->date_to . ' 23:59:59');
        }
        if ($request->keyword) {
            $query->where('comment', 'like', '%' . $request->keyword . '%');
        }

        $transactions = $query->paginate(50)->withQueryString();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'accounts' => Account::where('user_id', Auth::id())->get(),
            'categories' => TransactionCategory::where('user_id', Auth::id())->with('children')->whereNull('parent_id')->get(),
            'tags' => TransactionTag::where('user_id', Auth::id())->get(),
            'filters' => $request->only(['type', 'account_id', 'category_id', 'date_from', 'date_to', 'keyword']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:expense,income,transfer',
            'account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'nullable|exists:accounts,id',
            'category_id' => 'nullable|exists:transaction_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'to_amount' => 'nullable|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'comment' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:transaction_tags,id',
        ]);

        DB::transaction(function () use ($data, $request) {
            $transaction = Transaction::create([
                ...$data,
                'user_id' => Auth::id(),
            ]);

            if (!empty($data['tags'])) {
                $transaction->tags()->sync($data['tags']);
            }

            // Update account balances
            $account = Account::find($data['account_id']);
            if ($data['type'] === 'expense') {
                $account->decrement('balance', $data['amount']);
            } elseif ($data['type'] === 'income') {
                $account->increment('balance', $data['amount']);
            } elseif ($data['type'] === 'transfer') {
                $account->decrement('balance', $data['amount']);
                if (!empty($data['to_account_id'])) {
                    $toAccount = Account::find($data['to_account_id']);
                    $toAccount->increment('balance', $data['to_amount'] ?? $data['amount']);
                }
            }
        });

        return back()->with('success', 'Transaction created.');
    }

    public function update(Request $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $data = $request->validate([
            'type' => 'required|in:expense,income,transfer',
            'account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'nullable|exists:accounts,id',
            'category_id' => 'nullable|exists:transaction_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'to_amount' => 'nullable|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'comment' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
        ]);

        DB::transaction(function () use ($data, $transaction) {
            // Reverse old balance changes
            $oldAccount = Account::find($transaction->account_id);
            if ($transaction->type === 'expense') {
                $oldAccount->increment('balance', $transaction->amount);
            } elseif ($transaction->type === 'income') {
                $oldAccount->decrement('balance', $transaction->amount);
            } elseif ($transaction->type === 'transfer') {
                $oldAccount->increment('balance', $transaction->amount);
                if ($transaction->to_account_id) {
                    $oldToAccount = Account::find($transaction->to_account_id);
                    $oldToAccount->decrement('balance', $transaction->to_amount ?? $transaction->amount);
                }
            }

            $transaction->update($data);

            if (isset($data['tags'])) {
                $transaction->tags()->sync($data['tags']);
            }

            // Apply new balance changes
            $account = Account::find($data['account_id']);
            if ($data['type'] === 'expense') {
                $account->decrement('balance', $data['amount']);
            } elseif ($data['type'] === 'income') {
                $account->increment('balance', $data['amount']);
            } elseif ($data['type'] === 'transfer') {
                $account->decrement('balance', $data['amount']);
                if (!empty($data['to_account_id'])) {
                    $toAccount = Account::find($data['to_account_id']);
                    $toAccount->increment('balance', $data['to_amount'] ?? $data['amount']);
                }
            }
        });

        return back()->with('success', 'Transaction updated.');
    }

    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        DB::transaction(function () use ($transaction) {
            // Reverse balance
            $account = Account::find($transaction->account_id);
            if ($transaction->type === 'expense') {
                $account->increment('balance', $transaction->amount);
            } elseif ($transaction->type === 'income') {
                $account->decrement('balance', $transaction->amount);
            } elseif ($transaction->type === 'transfer') {
                $account->increment('balance', $transaction->amount);
                if ($transaction->to_account_id) {
                    $toAccount = Account::find($transaction->to_account_id);
                    $toAccount->decrement('balance', $transaction->to_amount ?? $transaction->amount);
                }
            }

            $transaction->delete();
        });

        return back()->with('success', 'Transaction deleted.');
    }
}
