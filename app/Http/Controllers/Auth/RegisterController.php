<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        // Password rule (Aarush's decision, 2026-12-05): exactly 6
        // numeric digits. This deliberately replaces the Phase 2
        // 12-character minimum — a 6-digit password has only 1,000,000
        // combinations (brute-force risk, recorded in §35).
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'regex:/^\d{6}$/', 'confirmed'],
        ], [
            'password.regex' => 'Password must be exactly 6 digits.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Registration stays open (it is the product's signup flow) but the
        // account is unverified until the 6-digit verification code is
        // entered. The code mail is sent explicitly here so it does not
        // depend on the Registered-event listener wiring. (User::
        // sendEmailVerificationNotification is overridden to issue a
        // code, not a signed link.)
        $user->sendEmailVerificationNotification();

        Auth::login($user);

        return redirect()->route('verification.notice')->with('success', 'Welcome to EcoHost! Please verify your email address to continue.');

    }
}
