<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ResellerExpenseController extends Controller
{
    public function index(Request $request)
    {
        $reseller = auth('reseller')->user();

        $expenses = Expense::with('category')
            ->where('reseller_id', $reseller->id)
            ->latest('expense_date')
            ->latest('id')
            ->paginate(20);

        $categories = ExpenseCategory::where(function ($q) use ($reseller) {
                $q->where('admin_id', $reseller->admin_id)
                    ->orWhere('reseller_id', $reseller->id);
            })
            ->withCount('expenses')
            ->get();

        $today = Expense::where('reseller_id', $reseller->id)
            ->whereDate('expense_date', today())->sum('amount');
        $week = Expense::where('reseller_id', $reseller->id)
            ->whereBetween('expense_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount');
        $month = Expense::where('reseller_id', $reseller->id)
            ->whereBetween('expense_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');

        return view('reseller.expenses.index', compact('expenses', 'categories', 'today', 'week', 'month'));
    }

    public function store(Request $request)
    {
        $reseller = auth('reseller')->user();

        $request->validate([
            'category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:255',
            'expense_date' => 'nullable|date',
        ]);

        Expense::create([
            'admin_id' => $reseller->admin_id,
            'reseller_id' => $reseller->id,
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'remark' => $request->remark,
            'expense_date' => $request->expense_date ?? now(),
            'created_by' => $reseller->id,
        ]);

        return back()->with('success', 'Expense added successfully');
    }

    public function update(Request $request, $id)
    {
        $reseller = auth('reseller')->user();
        $expense = Expense::where('reseller_id', $reseller->id)->findOrFail($id);

        $request->validate([
            'category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:255',
            'expense_date' => 'nullable|date',
        ]);

        $expense->update([
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'remark' => $request->remark,
            'expense_date' => $request->expense_date,
        ]);

        return back()->with('success', 'Expense updated successfully');
    }

    public function destroy($id)
    {
        $reseller = auth('reseller')->user();
        $expense = Expense::where('reseller_id', $reseller->id)->findOrFail($id);
        $expense->delete();

        return back()->with('success', 'Expense deleted successfully');
    }

    public function storeCategory(Request $request)
    {
        $reseller = auth('reseller')->user();

        $request->validate([
            'name' => 'required|string|max:100',
        ]);

        ExpenseCategory::create([
            'admin_id' => $reseller->admin_id,
            'reseller_id' => $reseller->id,
            'name' => $request->name,
        ]);

        return back()->with('success', 'Category added successfully');
    }

    public function destroyCategory($id)
    {
        $reseller = auth('reseller')->user();
        $category = ExpenseCategory::where(function ($q) use ($reseller) {
                $q->where('reseller_id', $reseller->id)
                    ->orWhere('admin_id', $reseller->admin_id);
            })
            ->findOrFail($id);

        if ($category->expenses()->count() > 0) {
            return back()->with('error', 'Category has expenses. Delete expenses first.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted successfully');
    }
}
