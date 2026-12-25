<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: user support tickets, replies, ratings and searchable FAQs (Feature 16).
 */
class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $faqs = Faq::where('is_published', true)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('question', 'like', "%{$search}%")
                    ->orWhere('answer', 'like', "%{$search}%");
            }))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $tickets = $request->user()->supportTickets()
            ->withCount('replies')
            ->latest('id')
            ->get();

        return view('support.index', [
            'faqs' => $faqs,
            'faqCategories' => Faq::CATEGORIES,
            'tickets' => $tickets,
            'search' => $search,
            'category' => $category,
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(SupportTicket::PRIORITIES))],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = $request->user()->supportTickets()->create([
            'subject' => $data['subject'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $ticket->replies()->create([
            'user_id' => $request->user()->id,
            'body' => $data['message'],
            'is_admin' => $request->user()->hasRole(User::ROLE_ADMIN),
        ]);

        User::where('role', User::ROLE_ADMIN)->get()->each(function (User $admin) use ($ticket, $request) {
            if ((int) $admin->id !== (int) $request->user()->id) {
                $admin->notify(new AppNotification(
                    'New support ticket',
                    "{$request->user()->name}: {$ticket->subject}",
                    route('support.tickets.show', $ticket, false),
                    'info',
                ));
            }
        });

        return redirect()->route('support.tickets.show', $ticket)->with('success', 'Support ticket opened. Our team will respond shortly.');
    }

    public function showTicket(Request $request, SupportTicket $ticket): View
    {
        $user = $request->user();
        abort_unless((int) $ticket->user_id === (int) $user->id || $user->hasRole(User::ROLE_ADMIN), 403);

        $ticket->load('user', 'replies.user');

        return view('support.show', [
            'ticket' => $ticket,
            'isAdmin' => $user->hasRole(User::ROLE_ADMIN),
            'isOwner' => (int) $ticket->user_id === (int) $user->id,
        ]);
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $ticket->user_id === (int) $user->id || $user->hasRole(User::ROLE_ADMIN), 403);

        $body = $request->validate(['body' => ['required', 'string', 'max:3000']])['body'];
        $isAdmin = $user->hasRole(User::ROLE_ADMIN);

        $ticket->replies()->create([
            'user_id' => $user->id,
            'body' => $body,
            'is_admin' => $isAdmin,
        ]);

        if ($isAdmin && $ticket->status === SupportTicket::STATUS_OPEN) {
            $ticket->update(['status' => SupportTicket::STATUS_IN_PROGRESS]);
        }

        if ($isAdmin && (int) $ticket->user_id !== (int) $user->id) {
            $ticket->user->notify(new AppNotification(
                'Support team replied',
                "New response on ticket \"{$ticket->subject}\".",
                route('support.tickets.show', $ticket, false),
                'info',
            ));
        } elseif (! $isAdmin) {
            User::where('role', User::ROLE_ADMIN)->get()->each(function (User $admin) use ($ticket, $user) {
                $admin->notify(new AppNotification(
                    'Ticket reply received',
                    "{$user->name} replied on \"{$ticket->subject}\".",
                    route('support.tickets.show', $ticket, false),
                    'info',
                ));
            });
        }

        return back()->with('success', 'Reply posted.');
    }

    public function rateTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if (! in_array($ticket->status, [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true)) {
            return back()->with('error', 'You can rate a ticket once it is resolved or closed.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'rating_feedback' => ['nullable', 'string', 'max:600'],
        ]);

        $ticket->update([
            'rating' => (int) $data['rating'],
            'rating_feedback' => ($data['rating_feedback'] ?? null) ?: null,
        ]);

        return back()->with('success', 'Thank you for rating our support!');
    }
}
