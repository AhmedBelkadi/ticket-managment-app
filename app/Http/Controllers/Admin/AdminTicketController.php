<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

class AdminTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with(['user', 'assignedSupport', 'category'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('client_id')) {
            $query->where('user_id', $request->client_id);
        }

        if ($request->filled('support_id')) {
            $query->where('assigned_to', $request->support_id);
        }

        if ($request->boolean('breached_only')) {
            $query->where('is_breached', true)->where('status', 'open');
        }

        $tickets = $query->paginate(10);

        foreach ($tickets as $ticket) {
            $ticket->refreshSlaBreach();
        }

        $clients = User::whereHas('role', function ($query) {
            $query->where('name', 'Utilisateur');
        })->get();

        $supports = User::whereHas('role', function ($query) {
            $query->where('name', 'Support');
        })->get();

        return view('admin.tickets.index', compact('tickets', 'clients', 'supports'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->refreshSlaBreach();
        $ticket->load(['user', 'assignedSupport', 'category', 'replies.user']);

        $supports = User::whereHas('role', function ($query) {
            $query->where('name', 'Support');
        })->get();

        return view('admin.tickets.show', compact('ticket', 'supports'));
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'support_id' => 'required|exists:users,id',
        ]);

        try {
            $ticket->update([
                'assigned_to' => $validated['support_id'],
                'status' => 'open',
            ]);

            return redirect()->route('admin.tickets.index')
                ->with('success', 'Ticket assigné avec succès !');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Erreur lors de l\'assignation du ticket : '.$e->getMessage()]);
        }
    }

    public function close(Request $request, Ticket $ticket)
    {
        try {
            $ticket->update([
                'status' => 'resolved',
                'is_breached' => false,
            ]);

            return redirect()->route('admin.tickets.index')
                ->with('success', 'Ticket fermé avec succès !');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Erreur lors de la fermeture du ticket : '.$e->getMessage()]);
        }
    }
}
