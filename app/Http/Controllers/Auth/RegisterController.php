<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class RegisterController extends Controller
{
    public function show()
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users',
            'nickname' => 'required|string|max:100',
            'email' => 'nullable|email|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'default_currency' => 'required|string|size:3',
        ]);

        $user = User::create([
            'username' => $request->username,
            'nickname' => $request->nickname,
            'email' => $request->email,
            'password' => $request->password,
            'default_currency' => $request->default_currency,
        ]);

        Auth::login($user);
        return redirect('/');
    }
}
