<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportController extends Controller
{
    /**
     * Public contact page. Guests and logged-in users alike can open a
     * ticket from here; the form posts to store().
     */
    public function contact()
    {
        return view('support.contact');
    }

    /**
     * New-ticket form for logged-in users (guests use the contact page).
     */
    public function create()
    {
        return view('support.create');
    }

    /**
     * Create a ticket. Open to guests (name + email required) and to
     * logged-in users (identity taken from the account when provided).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
        ]);

        $user = Auth::user();

        // Absent nullable fields are not present in $validated at all,
        // so use ?? (a missing 'name'/'email' used to throw here).
        $name = $validated['name'] ?? $user?->name;
        $email = $validated['email'] ?? $user?->email;

        if (empty($name) || empty($email)) {
            return back()
                ->withInput()
                ->withErrors([
                    'name' => 'Please tell us your name so we can reply to you.',
                    'email' => 'Please provide an email address so we can reply to you.',
                ]);
        }

        $ticket = SupportTicket::create([
            'user_id' => $user?->id,
            'name' => $name,
            'email' => $email,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        if ($user) {
            return redirect()
                ->route('support.tickets.show', $ticket)
                ->with('success', 'Your ticket #' . $ticket->id . ' was created. We will reply to ' . $ticket->email . ' by email.');
        }

        return redirect()
            ->route('support.contact')
            ->with('success', 'Thank you — your ticket #' . $ticket->id . ' was created. We will reply to ' . $ticket->email . ' by email. Keep this ticket number for your records.');
    }

    /**
     * Ticket list for the logged-in user. Admins see every ticket.
     */
    public function index()
    {
        $user = Auth::user();

        $query = SupportTicket::withCount('replies')->latest();

        if (!($user->is_admin ?? false)) {
            $query->where('user_id', $user->id);
        }

        $tickets = $query->paginate(15);

        return view('support.tickets', compact('tickets'));
    }

    /**
     * Ticket detail + reply thread. Owners and admins only.
     */
    public function show(SupportTicket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $ticket->load(['replies.user']);

        return view('support.ticket', compact('ticket'));
    }

    /**
     * Add a reply to a ticket. Owners and admins only. An admin reply
     * marks the ticket answered; an owner reply re-opens it.
     */
    public function reply(Request $request, SupportTicket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
        ]);

        $user = Auth::user();
        $isAdmin = (bool) ($user->is_admin ?? false);

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'author_name' => $user->name,
            'message' => $validated['message'],
        ]);

        $ticket->update([
            'status' => $isAdmin
                ? SupportTicket::STATUS_ANSWERED
                : SupportTicket::STATUS_OPEN,
        ]);

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('success', 'Your reply was added to ticket #' . $ticket->id . '.');
    }

    /**
     * Close a ticket. Owners and admins only.
     */
    public function close(SupportTicket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $ticket->update(['status' => SupportTicket::STATUS_CLOSED]);

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('success', 'Ticket #' . $ticket->id . ' was closed.');
    }

    protected function authorizeTicketAccess(SupportTicket $ticket): void
    {
        $user = Auth::user();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        if (($user->is_admin ?? false) || $ticket->user_id === $user->id) {
            return;
        }

        abort(403, 'You do not have access to this ticket.');
    }
}
