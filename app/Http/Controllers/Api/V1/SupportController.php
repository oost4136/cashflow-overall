<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupportTicketResource;
use App\Models\Setting;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function faqs()
    {
        $faqItems = Setting::get('faq_items');
        $faqs = [];

        if ($faqItems) {
            foreach (explode("\n", $faqItems) as $line) {
                $line = trim($line);

                if (! $line) {
                    continue;
                }

                $parts = explode('|', $line, 2);

                if (count($parts) === 2) {
                    $faqs[] = [
                        'question' => trim($parts[0]),
                        'answer' => trim($parts[1]),
                    ];
                }
            }
        }

        return response()->json(['faqs' => $faqs]);
    }

    public function index(Request $request)
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return SupportTicketResource::collection($tickets);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = SupportTicket::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? $request->user()->email,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        return response()->json([
            'message' => 'Thank you! Your ticket #'.$ticket->id.' has been received. We will get back to you shortly.',
            'ticket' => new SupportTicketResource($ticket),
        ], 201);
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        if ((int) $ticket->user_id !== (int) $request->user()->id) {
            abort(403, 'You are not allowed to view this ticket.');
        }

        return new SupportTicketResource($ticket);
    }
}
