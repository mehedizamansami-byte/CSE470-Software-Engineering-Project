<?php

namespace App\Http\Controllers;

use App\Models\Dispute;
use App\Models\JobDelivery;
use App\Models\MarketplaceJob;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: designer marketplace directory and job lifecycle (Feature 14).
 */
class MarketplaceController extends Controller
{
    /** Browse designers and filter by skill, location, budget, or availability. */
    public function designers(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $location = trim((string) $request->query('location', ''));
        $maxBudget = is_numeric($request->query('max_budget')) ? (int) $request->query('max_budget') : null;
        $onlyAvailable = $request->boolean('available');

        $designers = User::where('role', User::ROLE_DESIGNER)
            ->where('is_active', true)
            ->whereHas('designerProfile', function ($q) use ($search, $location, $maxBudget, $onlyAvailable) {
                if ($onlyAvailable) {
                    $q->where('is_available', true);
                }
                if ($location !== '') {
                    $q->where('location', 'like', "%{$location}%");
                }
                if ($maxBudget !== null && $maxBudget > 0) {
                    $q->where(fn ($p) => $p->whereNull('starting_price')->orWhere('starting_price', '<=', $maxBudget));
                }
                if ($search !== '') {
                    $q->where(function ($w) use ($search) {
                        $w->where('headline', 'like', "%{$search}%")
                            ->orWhere('bio', 'like', "%{$search}%")
                            ->orWhere('skills', 'like', "%{$search}%");
                    });
                }
            })
            ->when($search !== '', fn ($q) => $q->orWhere(function ($w) use ($search) {
                $w->where('role', User::ROLE_DESIGNER)
                    ->where('is_active', true)
                    ->whereHas('designerProfile')
                    ->where('name', 'like', "%{$search}%");
            }))
            ->with(['designerProfile' => fn ($q) => $q->withCount('items')])
            ->withAvg('receivedReviews', 'rating')
            ->withCount('receivedReviews')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('marketplace.designers', [
            'designers' => $designers,
            'search' => $search,
            'location' => $location,
            'maxBudget' => $maxBudget,
            'onlyAvailable' => $onlyAvailable,
        ]);
    }

    /** List marketplace jobs tailored to the user's role (seller workspace vs designer). */
    public function jobs(Request $request): View
    {
        $user = $request->user();
        $status = array_key_exists((string) $request->query('status'), MarketplaceJob::STATUSES) ? $request->query('status') : null;

        if ($user->hasRole(User::ROLE_DESIGNER)) {
            $myJobs = MarketplaceJob::with('seller.shop')
                ->where('designer_id', $user->id)
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')
                ->get();

            $openJobs = MarketplaceJob::with('seller.shop')
                ->where('status', MarketplaceJob::STATUS_OPEN)
                ->whereNull('designer_id')
                ->latest('id')
                ->get();

            return view('marketplace.jobs', [
                'isDesigner' => true,
                'jobs' => $myJobs,
                'openJobs' => $openJobs,
                'status' => $status,
            ]);
        }

        $owner = $this->owner($request);
        $jobs = $owner->postedJobs()
            ->with('designer')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->get();

        return view('marketplace.jobs', [
            'isDesigner' => false,
            'jobs' => $jobs,
            'openJobs' => collect(),
            'status' => $status,
        ]);
    }

    /** Seller workspace form to post a new design job. */
    public function createJob(Request $request): View
    {
        $this->owner($request);

        $designers = User::where('role', User::ROLE_DESIGNER)
            ->where('is_active', true)
            ->whereHas('designerProfile')
            ->with('designerProfile')
            ->orderBy('name')
            ->get();

        return view('marketplace.create-job', [
            'designers' => $designers,
            'selectedDesignerId' => $request->query('designer'),
            'categories' => MarketplaceJob::CATEGORIES,
        ]);
    }

    public function storeJob(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(MarketplaceJob::CATEGORIES)],
            'description' => ['required', 'string', 'max:3000'],
            'budget' => ['required', 'integer', 'min:100', 'max:1000000'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'designer_id' => ['nullable', 'integer'],
            'reference' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $targetDesigner = null;
        if (! empty($data['designer_id'])) {
            $targetDesigner = User::where('role', User::ROLE_DESIGNER)
                ->where('is_active', true)
                ->findOrFail((int) $data['designer_id']);
        }

        $refPath = $request->hasFile('reference')
            ? $request->file('reference')->store('marketplace/references', 'uploads')
            : null;

        $job = $owner->postedJobs()->create([
            'created_by' => $request->user()->id,
            'designer_id' => $targetDesigner?->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'description' => $data['description'],
            'budget' => (int) $data['budget'],
            'deadline' => ($data['deadline'] ?? null) ?: null,
            'reference_path' => $refPath,
            'status' => MarketplaceJob::STATUS_OPEN,
        ]);

        AuditLogger::log($owner, 'marketplace.job_posted', "Posted design job \"{$job->title}\" (৳{$job->budget})");

        if ($targetDesigner) {
            $targetDesigner->notify(new AppNotification(
                'New direct job offer',
                "{$owner->name} offered you \"{$job->title}\" (৳".number_format($job->budget).').',
                route('marketplace.jobs.show', $job, false),
                'info',
            ));
        }

        return redirect()->route('marketplace.jobs.show', $job)->with('success', "Job \"{$job->title}\" posted.");
    }

    public function showJob(Request $request, MarketplaceJob $job): View
    {
        abort_unless($job->canAccess($request->user()), 403);

        $job->load('seller.shop', 'designer.designerProfile', 'deliveries.designer', 'messages.sender', 'review.seller', 'disputes.opener', 'disputes.resolver');

        return view('marketplace.show-job', [
            'job' => $job,
            'isClient' => $job->belongsToClientWorkspace($request->user()),
            'isAssignedDesigner' => $job->isAssignedDesigner($request->user()),
            'canChat' => $job->belongsToClientWorkspace($request->user()) || $job->isAssignedDesigner($request->user()) || $request->user()->hasRole(User::ROLE_ADMIN),
            'canDispute' => ($job->belongsToClientWorkspace($request->user()) || $job->isAssignedDesigner($request->user()))
                && in_array($job->status, [MarketplaceJob::STATUS_IN_PROGRESS, MarketplaceJob::STATUS_DELIVERED, MarketplaceJob::STATUS_REVISION], true)
                && ! $job->disputes->whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW])->count(),
            'canAccept' => $request->user()->hasRole(User::ROLE_DESIGNER)
                && $job->status === MarketplaceJob::STATUS_OPEN
                && ($job->designer_id === null || (int) $job->designer_id === (int) $request->user()->id),
        ]);
    }

    /** Designer accepts an open job. */
    public function acceptJob(Request $request, MarketplaceJob $job): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole(User::ROLE_DESIGNER), 403);

        if ($job->status !== MarketplaceJob::STATUS_OPEN || ($job->designer_id !== null && (int) $job->designer_id !== (int) $user->id)) {
            return back()->with('error', 'This job is no longer available to accept.');
        }

        $job->update([
            'designer_id' => $user->id,
            'status' => MarketplaceJob::STATUS_IN_PROGRESS,
            'accepted_at' => now(),
        ]);

        $job->seller->notify(new AppNotification(
            'Designer accepted your job',
            "{$user->name} accepted \"{$job->title}\" and started working on it.",
            route('marketplace.jobs.show', $job, false),
            'success',
        ));

        return redirect()->route('marketplace.jobs.show', $job)->with('success', 'You accepted this job. Deliver your work when ready.');
    }

    /** Assigned designer submits a deliverable. */
    public function deliverJob(Request $request, MarketplaceJob $job): RedirectResponse
    {
        abort_unless($job->isAssignedDesigner($request->user()), 403);

        if (! in_array($job->status, [MarketplaceJob::STATUS_IN_PROGRESS, MarketplaceJob::STATUS_REVISION], true)) {
            return back()->with('error', 'You can only deliver work while the job is in progress or awaiting revision.');
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,zip', 'max:6144'],
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('marketplace/deliveries', 'uploads')
            : null;

        $job->deliveries()->create([
            'designer_id' => $request->user()->id,
            'message' => $data['message'],
            'file_path' => $filePath,
            'status' => JobDelivery::STATUS_SUBMITTED,
        ]);

        $job->update(['status' => MarketplaceJob::STATUS_DELIVERED]);

        $job->seller->notify(new AppNotification(
            'Work delivered',
            "{$request->user()->name} submitted a delivery for \"{$job->title}\".",
            route('marketplace.jobs.show', $job, false),
            'info',
        ));

        return back()->with('success', 'Delivery submitted to the client.');
    }

    /** Client approves the latest delivery and completes the job. */
    public function approveJob(Request $request, MarketplaceJob $job): RedirectResponse
    {
        abort_unless($job->belongsToClientWorkspace($request->user()), 403);

        if ($job->status !== MarketplaceJob::STATUS_DELIVERED) {
            return back()->with('error', 'Only delivered work can be approved.');
        }

        $job->deliveries()->first()?->update(['status' => JobDelivery::STATUS_APPROVED]);
        $job->update(['status' => MarketplaceJob::STATUS_APPROVED, 'approved_at' => now()]);

        AuditLogger::log($this->owner($request), 'marketplace.job_approved', "Approved delivery for job \"{$job->title}\"");

        $job->designer?->notify(new AppNotification(
            'Delivery approved!',
            "The client approved your work on \"{$job->title}\".",
            route('marketplace.jobs.show', $job, false),
            'success',
        ));

        return back()->with('success', 'Delivery approved! You can now leave a review for the designer.');
    }

    /** Client requests a revision on the latest delivery. */
    public function requestRevision(Request $request, MarketplaceJob $job): RedirectResponse
    {
        abort_unless($job->belongsToClientWorkspace($request->user()), 403);

        if ($job->status !== MarketplaceJob::STATUS_DELIVERED) {
            return back()->with('error', 'Revisions can only be requested on delivered work.');
        }

        $note = $request->validate([
            'revision_note' => ['required', 'string', 'max:1500'],
        ])['revision_note'];

        $job->deliveries()->first()?->update([
            'status' => JobDelivery::STATUS_REVISION,
            'revision_note' => $note,
        ]);
        $job->update(['status' => MarketplaceJob::STATUS_REVISION]);

        AuditLogger::log($this->owner($request), 'marketplace.revision_requested', "Requested revision on job \"{$job->title}\"");

        $job->designer?->notify(new AppNotification(
            'Revision requested',
            "The client requested changes on \"{$job->title}\".",
            route('marketplace.jobs.show', $job, false),
            'warning',
        ));

        return back()->with('success', 'Revision request sent to the designer.');
    }

    /** Client cancels an open job before it is accepted. */
    public function cancelJob(Request $request, MarketplaceJob $job): RedirectResponse
    {
        abort_unless($job->belongsToClientWorkspace($request->user()), 403);

        if ($job->status !== MarketplaceJob::STATUS_OPEN) {
            return back()->with('error', 'Only open jobs can be cancelled.');
        }

        $job->update(['status' => MarketplaceJob::STATUS_CANCELLED]);
        AuditLogger::log($this->owner($request), 'marketplace.job_cancelled', "Cancelled open job \"{$job->title}\"");

        return back()->with('success', 'Job cancelled.');
    }

    /** Send a job chat message between client workspace and assigned designer. */
    public function sendMessage(Request $request, MarketplaceJob $job): RedirectResponse
    {
        $user = $request->user();
        $allowed = $job->belongsToClientWorkspace($user) || $job->isAssignedDesigner($user) || $user->hasRole(User::ROLE_ADMIN);
        abort_unless($allowed, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('marketplace/chat', 'uploads')
            : null;

        $job->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['body'],
            'attachment_path' => $path,
        ]);

        $recipients = $user->hasRole(User::ROLE_ADMIN)
            ? collect([$job->seller, $job->designer])
            : collect([$job->isAssignedDesigner($user) ? $job->seller : $job->designer]);

        $recipients->filter()->unique('id')->each(function (User $recipient) use ($job, $user, $data) {
            if ((int) $recipient->id !== (int) $user->id) {
                $recipient->notify(new AppNotification(
                    "New message on \"{$job->title}\"",
                    "{$user->name}: ".Str::limit($data['body'], 90),
                    route('marketplace.jobs.show', $job, false),
                    'info',
                ));
            }
        });

        return back()->with('success', 'Message sent.');
    }

    /** Client leaves a 1-5 star review for the designer once a job is approved. */
    public function storeReview(Request $request, MarketplaceJob $job): RedirectResponse
    {
        abort_unless($job->belongsToClientWorkspace($request->user()), 403);

        if ($job->status !== MarketplaceJob::STATUS_APPROVED || ! $job->designer_id) {
            return back()->with('error', 'You can only review an approved job.');
        }

        if ($job->review()->exists()) {
            return back()->with('error', 'You have already reviewed this job.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $job->review()->create([
            'seller_id' => $this->owner($request)->id,
            'designer_id' => $job->designer_id,
            'rating' => (int) $data['rating'],
            'comment' => ($data['comment'] ?? null) ?: null,
        ]);

        AuditLogger::log($this->owner($request), 'marketplace.reviewed', "Rated {$job->designer?->name} {$data['rating']}/5 on \"{$job->title}\"");

        $job->designer?->notify(new AppNotification(
            "New {$data['rating']}-star review",
            "{$this->owner($request)->name} left a {$data['rating']}/5 review on \"{$job->title}\".",
            route('designers.show', $job->designer, false),
            'success',
        ));

        return back()->with('success', 'Thank you! Your review has been published.');
    }

    /** Either participant opens a dispute for admin resolution (Features 14 & 17). */
    public function openDispute(Request $request, MarketplaceJob $job): RedirectResponse
    {
        $user = $request->user();
        abort_unless($job->belongsToClientWorkspace($user) || $job->isAssignedDesigner($user), 403);

        if (! in_array($job->status, [MarketplaceJob::STATUS_IN_PROGRESS, MarketplaceJob::STATUS_DELIVERED, MarketplaceJob::STATUS_REVISION], true)) {
            return back()->with('error', 'Disputes can only be opened on active or delivered jobs.');
        }

        if ($job->disputes()->whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW])->exists()) {
            return back()->with('error', 'A dispute is already open for this job.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:160'],
            'details' => ['required', 'string', 'max:2000'],
        ]);

        $job->disputes()->create([
            'opened_by' => $user->id,
            'reason' => $data['reason'],
            'details' => $data['details'],
            'status' => Dispute::STATUS_OPEN,
        ]);

        $job->update(['status' => MarketplaceJob::STATUS_DISPUTED]);

        $counterparty = $job->isAssignedDesigner($user) ? $job->seller : $job->designer;
        $counterparty?->notify(new AppNotification(
            "Dispute opened on \"{$job->title}\"",
            "{$user->name} opened a dispute: {$data['reason']}",
            route('marketplace.jobs.show', $job, false),
            'warning',
        ));

        User::where('role', User::ROLE_ADMIN)->get()->each(function (User $admin) use ($job, $user, $data) {
            $admin->notify(new AppNotification(
                'New marketplace dispute',
                "{$user->name} opened a dispute on \"{$job->title}\": {$data['reason']}",
                route('marketplace.jobs.show', $job, false),
                'warning',
            ));
        });

        return back()->with('success', 'Dispute opened. An administrator has been notified.');
    }
}
