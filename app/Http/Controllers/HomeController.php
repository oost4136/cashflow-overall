<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    public function index()
    {
        return view('pages.home');
    }

    public function offline()
    {
        return view('pages.offline');
    }

    public function rules()
    {
        $rulesContent = Setting::get('rules_content');

        return view('pages.rules', compact('rulesContent'));
    }

    public function support()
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
                    $faqs[] = ['question' => trim($parts[0]), 'answer' => trim($parts[1])];
                }
            }
        }

        return view('pages.support', compact('faqs'));
    }

    public function submitSupport(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $validated['email'] = $validated['email'] ?? $request->user()?->email;

        $ticket = SupportTicket::create([
            'user_id' => $request->user()?->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        Log::info('Support ticket created', ['ticket_id' => $ticket->id]);

        if ($request->user()) {
            return redirect()->route('support.tickets.show', $ticket)
                ->with('success', 'Thank you! Your ticket #'.$ticket->id.' has been received. We will get back to you shortly.');
        }

        return redirect()->back()
            ->with('success', 'Thank you! Your message (Ticket #'.$ticket->id.') has been received. Our team will contact you shortly.');
    }

    public function myTickets(Request $request)
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('support.tickets', compact('tickets'));
    }

    public function showTicket(SupportTicket $ticket)
    {
        if (! request()->user()->isAdmin() && $ticket->user_id !== request()->user()->id) {
            abort(403, 'You are not allowed to view this ticket.');
        }

        return view('support.ticket-show', compact('ticket'));
    }
}
