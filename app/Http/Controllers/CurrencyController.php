<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    /**
     * Store the visitor's display currency in the session.
     * Only INR and USD are supported. Prices are stored in INR and
     * converted for display — the session value never changes a price.
     */
    public function set(Request $request)
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', 'in:INR,USD'],
        ]);

        session(['currency' => $validated['currency']]);

        return back();
    }
}
