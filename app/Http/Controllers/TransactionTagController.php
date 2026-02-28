<?php

namespace App\Http\Controllers;

use App\Models\TransactionTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionTagController extends Controller
{
    public function index()
    {
        $tags = TransactionTag::where('user_id', Auth::id())->orderBy('name')->get();
        return Inertia::render('Tags/Index', ['tags' => $tags]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:50']);
        $data['user_id'] = Auth::id();
        TransactionTag::create($data);
        return back()->with('success', 'Tag created.');
    }

    public function update(Request $request, TransactionTag $transactionTag)
    {
        $this->authorize('update', $transactionTag);
        $data = $request->validate(['name' => 'required|string|max:50']);
        $transactionTag->update($data);
        return back()->with('success', 'Tag updated.');
    }

    public function destroy(TransactionTag $transactionTag)
    {
        $this->authorize('delete', $transactionTag);
        $transactionTag->delete();
        return back()->with('success', 'Tag deleted.');
    }
}
