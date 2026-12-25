<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\SupportTicket;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: admin ticket queue, ticket stats, status updates and FAQ manager (Feature 16).
 */
class AdminSupportController extends Controller
{
    public function tickets(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), SupportTicket::STATUSES) ? $request->query('status') : null;

        $tickets = SupportTicket::with('user')
            ->withCount('replies')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $avgRating = SupportTicket::whereNotNull('rating')->avg('rating');

        return view('admin.tickets', [
            'tickets' => $tickets,
            'status' => $status,
            'stats' => [
                'total' => SupportTicket::count(),
                'open' => SupportTicket::where('status', SupportTicket::STATUS_OPEN)->count(),
                'in_progress' => SupportTicket::where('status', SupportTicket::STATUS_IN_PROGRESS)->count(),
                'resolved' => SupportTicket::where('status', SupportTicket::STATUS_RESOLVED)->count(),
                'closed' => SupportTicket::where('status', SupportTicket::STATUS_CLOSED)->count(),
                'rated' => SupportTicket::whereNotNull('rating')->count(),
                'avg_rating' => $avgRating !== null ? round((float) $avgRating, 1) : null,
            ],
        ]);
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', Rule::in(array_keys(SupportTicket::STATUSES))],
        ])['status'];

        $ticket->update([
            'status' => $status,
            'resolved_at' => in_array($status, [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true) ? ($ticket->resolved_at ?? now()) : null,
        ]);

        if ((int) $ticket->user_id !== (int) $request->user()->id) {
            $ticket->user->notify(new AppNotification(
                'Support ticket updated',
                "Your ticket \"{$ticket->subject}\" is now {$ticket->statusLabel()}.",
                route('support.tickets.show', $ticket, false),
                $status === SupportTicket::STATUS_RESOLVED ? 'success' : 'info',
            ));
        }

        return back()->with('success', "Ticket status set to {$ticket->statusLabel()}.");
    }

    public function faqs(): View
    {
        return view('admin.faqs', [
            'faqs' => Faq::orderBy('sort_order')->orderBy('id')->get(),
            'categories' => Faq::CATEGORIES,
        ]);
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $faq = Faq::create($this->validatedFaq($request));

        return redirect()->route('admin.faqs')->with('success', "FAQ \"{$faq->question}\" created.");
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validatedFaq($request));

        return redirect()->route('admin.faqs')->with('success', 'FAQ updated.');
    }

    public function destroyFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.faqs')->with('success', 'FAQ deleted.');
    }

    private function validatedFaq(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:3000'],
            'category' => ['required', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        return [
            'question' => $data['question'],
            'answer' => $data['answer'],
            'category' => $data['category'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
        ];
    }
}
