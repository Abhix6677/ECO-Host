<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your email — EcoHost</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0f172a; color: #e2e8f0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; padding: 1rem; }
        .card { width: 100%; max-width: 460px; background: #1e293b; border: 1px solid #334155; border-radius: 14px; padding: 2rem; text-align: center; }
        h1 { margin: 0 0 .5rem; font-size: 1.5rem; color: #f8fafc; }
        p { line-height: 1.6; color: #cbd5e1; }
        .ok { background: #14532d; border: 1px solid #22c55e; color: #bbf7d0; border-radius: 8px; padding: .75rem 1rem; }
        button { display: block; width: 100%; margin-top: 1rem; padding: .8rem 1rem; border: 0; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; background: #0ea5e9; color: #fff; }
        button.link { background: transparent; color: #94a3b8; font-weight: 400; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Verify your email</h1>
        <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Click the link in that email to unlock your EcoHost dashboard.</p>
        @if (session('success'))
            <p class="ok">{{ session('success') }}</p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit">Resend verification email</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link">Log out</button>
        </form>
    </div>
</body>
</html>
