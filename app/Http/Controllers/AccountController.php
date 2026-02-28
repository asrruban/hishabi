<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = Account::where('user_id', Auth::id())
            ->orderBy('order_index')
            ->get();

        return Inertia::render('Accounts/Index', ['accounts' => $accounts]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:cash,checking,savings,credit_card,investment,debt,virtual,receivable,certificate',
            'icon' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'currency' => 'required|string|max:10',
            'opening_balance' => 'required|numeric',
            'include_in_net_worth' => 'boolean',
            'comment' => 'nullable|string',
        ]);

        $data['user_id'] = Auth::id();
        $data['balance'] = $data['opening_balance'];

        $account = Account::create($data);
        return back()->with('success', 'Account created.');
    }

    public function update(Request $request, Account $account)
    {
        $this->authorize('update', $account);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string',
            'icon' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'currency' => 'required|string|max:10',
            'opening_balance' => 'required|numeric',
            'include_in_net_worth' => 'boolean',
            'visible' => 'boolean',
            'comment' => 'nullable|string',
        ]);

        $account->update($data);
        return back()->with('success', 'Account updated.');
    }

    public function destroy(Account $account)
    {
        $this->authorize('delete', $account);
        $account->delete();
        return back()->with('success', 'Account deleted.');
    }
}
