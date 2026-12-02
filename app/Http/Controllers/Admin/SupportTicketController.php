<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = SupportTicket::with('user')->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $tickets = $query->paginate(20)->withQueryString();
        $statusCounts = SupportTicket::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.tickets', compact('tickets', 'statusCounts'));
    }

    public function show(SupportTicket $ticket)
    {
        return view('admin.ticket-show', compact('ticket'));
    }

    public function update(Request $request, SupportTicket $ticket)
    {
        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(SupportTicket::getStatusLabel())),
            'admin_reply' => 'nullable|string|max:5000',
        ]);

        $ticket->update([
            'status' => $validated['status'],
            'admin_reply' => $validated['admin_reply'] ?? $ticket->admin_reply,
            'resolved_at' => in_array($validated['status'], [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED])
                ? now()
                : null,
        ]);

        Activity::log('ticket_updated', "Updated support ticket #{$ticket->id} ({$ticket->subject}) to {$validated['status']}");

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('success', 'Ticket updated successfully.');
    }
}
