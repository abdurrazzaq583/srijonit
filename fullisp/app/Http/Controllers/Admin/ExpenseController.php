<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $expenses = Expense::with('category')->latest('expense_date')->latest('id')->paginate(20);
        $categories = ExpenseCategory::withCount('expenses')->get();

        $today = Expense::whereDate('expense_date', today())->sum('amount');
        $week = Expense::whereBetween('expense_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount');
        $month = Expense::whereBetween('expense_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');

        return view('admin.expenses.index', compact('expenses', 'categories', 'today', 'week', 'month'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:255',
            'expense_date' => 'nullable|date',
        ]);

        Expense::create([
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'remark' => $request->remark,
            'expense_date' => $request->expense_date ?? now(),
            'created_by' => auth('admin')->id(),
        ]);

        return back()->with('success', 'খরচ যোগ করা হয়েছে');
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:expense_categories,name',
        ]);

        ExpenseCategory::create(['name' => $request->name]);

        return back()->with('success', 'খরচ ক্যাটাগরি যোগ করা হয়েছে');
    }

    public function update(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);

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

        return back()->with('success', 'খরচ আপডেট করা হয়েছে');
    }

    public function destroy($id)
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();

        return back()->with('success', 'খরচ ডিলিট করা হয়েছে');
    }

    public function destroyCategory($id)
    {
        $category = ExpenseCategory::findOrFail($id);

        if ($category->expenses()->count() > 0) {
            return back()->with('error', 'এই ক্যাটাগরির অধীনে খরচ আছে। আগে খরচ ডিলিট করুন, তারপর ক্যাটাগরি ডিলিট করুন।');
        }

        $category->delete();

        return back()->with('success', 'ক্যাটাগরি ডিলিট করা হয়েছে');
    }
}
