<?php

namespace App\Http\Controllers\Utilisateur;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use App\Support\SlaCalculator;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index()
    {
        $query = Ticket::with('category')->where('user_id', auth()->id());

        if (request()->filled('status')) {
            $query->where('status', request('status'));
        }

        if (request()->filled('search')) {
            $search = request('search');
            $query->where('title', 'like', "%{$search}%");
        }

        $tickets = $query->latest()->paginate(10)->withQueryString();

        foreach ($tickets as $ticket) {
            $ticket->refreshSlaBreach();
        }

        return view('regular-user.tickets.index', compact('tickets'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('regular-user.tickets.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'priority' => 'required|in:low,medium,high,urgent',
        ]);

        $dueDate = SlaCalculator::dueDateFor($validated['priority']);

        Ticket::create([
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category_id' => $validated['category_id'],
            'priority' => $validated['priority'],
            'due_date' => $dueDate,
            'is_breached' => false,
            'status' => 'open',
        ]);

        return redirect()->route('tickets.index')
            ->with('success', 'Ticket créé avec succès ! Nous vous répondrons dans les plus brefs délais.');
    }

    public function show(Ticket $ticket)
    {
        if ($ticket->user_id !== auth()->id()) {
            abort(403);
        }

        $ticket->refreshSlaBreach();
        $ticket->load(['assignedSupport', 'category', 'publicReplies.user']);

        return view('regular-user.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $ticket->replies()->create([
            'user_id' => auth()->id(),
            'message' => $validated['message'],
            'is_internal' => false,
        ]);

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Votre réponse a été ajoutée avec succès.');
    }

    public function edit(Ticket $ticket)
    {
        //
    }

    public function update(Request $request, Ticket $ticket)
    {
        //
    }

    public function destroy(Ticket $ticket)
    {
        //
    }
}
