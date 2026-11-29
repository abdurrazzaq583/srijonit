<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\ResellerStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ResellerStaffController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $staff = $reseller->staff()->orderByDesc('id')->get();

        return view('reseller.staff.index', compact('staff', 'reseller'));
    }

    public function create()
    {
        $reseller = Auth::guard('reseller')->user();

        return view('reseller.staff.create', compact('reseller'));
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|min:3|max:100|unique:reseller_staff,username',
            'email' => 'nullable|email|max:255',
            'password' => 'required|string|min:6',
        ]);

        $reseller->staff()->create([
            'admin_id' => $reseller->admin_id,
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password,
            'permissions' => [
                'modules' => $request->modules ?? [],
                'actions' => $request->actions ?? [],
            ],
            'status' => true,
        ]);

        return redirect()->route('reseller.staff.index')->with('success', 'Staff member created');
    }

    public function edit($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $member = $reseller->staff()->findOrFail($id);

        return view('reseller.staff.edit', compact('member', 'reseller'));
    }

    public function update(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $member = $reseller->staff()->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:100', Rule::unique('reseller_staff', 'username')->ignore($member->id)],
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
        ]);

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'permissions' => [
                'modules' => $request->modules ?? [],
                'actions' => $request->actions ?? [],
            ],
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $member->update($data);

        return redirect()->route('reseller.staff.index')->with('success', 'Staff member updated');
    }

    public function toggle($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $member = $reseller->staff()->findOrFail($id);

        $member->update(['status' => ! $member->status]);

        return back()->with('success', 'Staff status updated');
    }

    public function destroy($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $member = $reseller->staff()->findOrFail($id);

        $member->delete();

        return redirect()->route('reseller.staff.index')->with('success', 'Staff member deleted');
    }
}
