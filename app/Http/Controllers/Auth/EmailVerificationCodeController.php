<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationCodeService;
use Illuminate\Http\Request;

/**
 * Email verification by 6-digit CODE. There is no verification
 * link anywhere in this flow: the user types the code mailed to
 * them on the standalone verify page (layouts.guest — no dashboard
 * chrome). A correct code unlocks the dashboard; a wrong, expired
 * or locked-out code keeps the user on the verify page with an error.
 */
class EmailVerificationCodeController extends Controller
{
    public function __construct(
        protected EmailVerificationCodeService $codes,
    ) {
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.regex' => 'Enter the 6-digit code sent to your email.',
        ]);

        $result = $this->codes->verify($request->user(), $request->input('code'));

        return match ($result) {
            'verified' => redirect()
                ->route('dashboard')
                ->with('success', 'Email verified successfully!'),
            'expired' => back()->withErrors([
                'code' => 'That code has expired. Request a new code below.',
            ]),
            'locked' => back()->withErrors([
                'code' => 'Too many wrong attempts. That code no longer works — request a new code below.',
            ]),
            default => back()->withErrors([
                'code' => 'That code is incorrect. Please try again.',
            ]),
        };
    }

    public function resend(Request $request)
    {
        $result = $this->codes->send($request->user());

        return match ($result['status']) {
            'sent' => back()->with('success', 'A new verification code has been sent to your email.'),
            'send_failed' => back()->withErrors([
                'code' => 'We could not send your verification code right now. Please try again in a little while.',
            ]),
            'cooldown' => back()->withErrors([
                'code' => 'Please wait '.$result['wait_seconds'].' seconds before requesting a new code.',
            ]),
            'too_many_resends' => back()->withErrors([
                'code' => 'You have requested too many codes. Wait for the current code to expire, then request a new one.',
            ]),
        };
    }
}
