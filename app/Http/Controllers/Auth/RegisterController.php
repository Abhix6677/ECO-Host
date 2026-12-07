<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationCodeService;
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
        // Password rule (Aarush's correction, 2026-12-07): minimum 6 digits (was exactly 6)
        // numeric digits. This deliberately replaces the Phase 2
        // 12-character minimum — a 6-digit password has only 1,000,000
        // combinations (brute-force risk, recorded in §35).
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'regex:/^\d{6,}$/', 'confirmed'],
        ], [
            'password.regex' => 'Password must be at least 6 digits.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Registration stays open (it is the product's signup flow) but the
        // account is unverified until the 6-digit verification code is
        // entered. The code mail is sent explicitly here — via the
        // service, not the void User override — so the caller can see
        // whether the mail actually went out. A mail failure must NEVER
        // break registration: the account is created, the user is logged
        // in, and the verify page explains the code could not be sent
        // yet (the code row already exists, so a later resend can still
        // deliver it once mail works — e.g. after the sender domain is
        // verified in Resend).
        $sendResult = app(EmailVerificationCodeService::class)->send($user);

        Auth::login($user);

        if (($sendResult['status'] ?? 'sent') === 'send_failed') {
            return redirect()->route('verification.notice')->with('warning', 'Your account was created, but we could not send your verification code right now. Please request a new code on this page.');
        }

        return redirect()->route('verification.notice')->with('success', 'Welcome to EcoHost! Please verify your email address to continue.');

    }
}
