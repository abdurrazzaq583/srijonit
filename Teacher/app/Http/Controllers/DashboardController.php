<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $jobs = $user->tuitionJobs()->latest()->get();

        $applications = $user->applications()->with('tuitionJob')->latest()->get();

        return view('dashboard', [
            'user'         => $user,
            'jobs'         => $jobs,
            'applications' => $applications,
        ]);
    }
}
