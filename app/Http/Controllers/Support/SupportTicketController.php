<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with(['user', 'category'])
            ->where('assigned_to', auth()->id());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
                        $userQuery->where('name', 'like', "%{$searchTerm}%");
                    });
            });
        }

        $tickets = $query->latest()->paginate(10);

        foreach ($tickets as $ticket) {
            $ticket->refreshSlaBreach();
        }

        return view('support.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->refreshSlaBreach();
        $ticket->load(['user', 'category', 'replies.user']);

        return view('support.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        if ($ticket->assigned_to !== auth()->id()) {
            abort(403, 'You are not authorized to reply to this ticket.');
        }

        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'is_internal' => 'nullable|boolean',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'message' => $validated['message'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        $msg = $request->boolean('is_internal')
            ? 'Internal note added'
            : 'Reply sent successfully';

        return redirect()->back()->with('success', $msg);
    }

    public function resolve(Ticket $ticket)
    {
        if ($ticket->assigned_to !== auth()->id()) {
            abort(403, 'You are not authorized to resolve this ticket.');
        }

        $ticket->update([
            'status' => 'resolved',
            'is_breached' => false,
        ]);

        return redirect()->route('support.tickets.index')->with('success', 'Ticket marked as resolved');
    }
}
