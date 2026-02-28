<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserSettingsController extends Controller
{
    public function index()
    {
        return Inertia::render('Settings/Index', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'nickname' => 'required|string|max:100',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'default_currency' => 'required|string|max:10',
            'timezone' => 'required|string',
            'language' => 'required|string',
            'first_day_of_week' => 'required|string',
            'long_date_format' => 'nullable|string',
            'short_date_format' => 'nullable|string',
            'long_time_format' => 'nullable|string',
            'short_time_format' => 'nullable|string',
            'decimal_separator' => 'nullable|string|max:5',
            'digit_grouping_symbol' => 'nullable|string|max:5',
            'avatar_color' => 'nullable|string|max:20',
        ]);

        $user->update($data);
        return back()->with('success', 'Settings updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => $request->password]);
        return back()->with('success', 'Password updated.');
    }
}
