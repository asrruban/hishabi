<?php

namespace App\Http\Controllers;

use App\Models\TransactionCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionCategoryController extends Controller
{
    public function index()
    {
        $categories = TransactionCategory::where('user_id', Auth::id())
            ->with('children')
            ->whereNull('parent_id')
            ->orderBy('type')
            ->orderBy('order_index')
            ->get();

        return Inertia::render('Categories/Index', ['categories' => $categories]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:expense,income,transfer',
            'parent_id' => 'nullable|exists:transaction_categories,id',
            'icon' => 'nullable|string',
            'color' => 'nullable|string|max:20',
        ]);

        $data['user_id'] = Auth::id();
        TransactionCategory::create($data);
        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, TransactionCategory $transactionCategory)
    {
        $this->authorize('update', $transactionCategory);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'icon' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'visible' => 'boolean',
        ]);

        $transactionCategory->update($data);
        return back()->with('success', 'Category updated.');
    }

    public function destroy(TransactionCategory $transactionCategory)
    {
        $this->authorize('delete', $transactionCategory);
        $transactionCategory->delete();
        return back()->with('success', 'Category deleted.');
    }
}
