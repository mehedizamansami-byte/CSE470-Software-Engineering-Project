<?php

namespace App\Http\Controllers;

use App\Models\BrandKit;
use App\Models\CreditTransaction;
use App\Models\Dispute;
use App\Models\MarketplaceJob;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: admin users (roles, suspend/unsuspend, delete), dispute resolution,
 * platform analytics, and subscription pricing-tier editing (Features 2 & 17).
 */
class AdminController extends Controller
{
    public function users(Request $request): View
    {
        $role = in_array($request->query('role'), User::ROLES, true) ? $request->query('role') : null;
        $status = in_array($request->query('status'), ['active', 'suspended'], true) ? $request->query('status') : null;

        return view('admin.users', [
            'users' => User::when($role, fn ($q) => $q->where('role', $role))
                ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                ->when($status === 'suspended', fn ($q) => $q->where('is_active', false))
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'role' => $role,
            'status' => $status,
        ]);
    }

    /** Change a user's role. Collaborators are only created through team invitations. */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_SELLER, User::ROLE_DESIGNER, User::ROLE_ADMIN])],
        ]);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own role.');
        }

        if ($user->role === User::ROLE_COLLABORATOR) {
            return back()->with('error', 'Collaborator roles are managed by their seller on the Team page.');
        }

        $user->update(['role' => $data['role']]);
        $user->notify(new AppNotification('Your role changed', 'An administrator changed your role to '.ucfirst($data['role']).'.', route('dashboard', [], false)));

        return back()->with('success', "{$user->name} is now a ".ucfirst($data['role']).'.');
    }

    /** Feature 17: suspend a user account (immediately blocks web, login, and JWT API). */
    public function suspend(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        $user->forceFill(['is_active' => false])->save();

        return back()->with('success', "{$user->name} has been suspended.");
    }

    /** Feature 17: restore a suspended user account. */
    public function unsuspend(User $user): RedirectResponse
    {
        $user->forceFill(['is_active' => true])->save();
        $user->notify(new AppNotification('Account reactivated', 'An administrator unsuspended your account. Welcome back!', route('dashboard', [], false), 'success'));

        return back()->with('success', "{$user->name} has been unsuspended.");
    }

    /** Feature 17: permanently delete a user account safely. */
    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own admin account here.');
        }

        $name = $user->name;

        DB::transaction(function () use ($user) {
            if ($user->role === User::ROLE_SELLER) {
                $collaboratorIds = $user->teamMembers()->whereNotNull('user_id')->pluck('user_id');
                User::whereIn('id', $collaboratorIds)->get()->each(function (User $collaborator) {
                    $collaborator->notifications()->delete();
                    $collaborator->delete();
                });
            }

            $user->notifications()->delete();
            $user->delete();
        });

        return back()->with('success', "Account \"{$name}\" permanently deleted.");
    }

    /** Read-only matrix of which role can use which feature. */
    public function roles(): View
    {
        return view('admin.roles', [
            'permissions' => config('brandbondhu.all_permissions'),
            'rolePermissions' => config('brandbondhu.role_permissions'),
            'grantable' => array_keys(config('brandbondhu.workspace_permissions')),
            'roles' => User::ROLES,
        ]);
    }

    /** Feature 17: marketplace dispute resolution queue. */
    public function disputes(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Dispute::STATUSES) ? $request->query('status') : null;

        $disputes = Dispute::with('job.seller', 'job.designer', 'opener', 'resolver')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.disputes', [
            'disputes' => $disputes,
            'status' => $status,
            'openCount' => Dispute::whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW])->count(),
        ]);
    }

    /** Feature 17: resolve or dismiss a marketplace dispute and update the job status. */
    public function resolveDispute(Request $request, Dispute $dispute): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Dispute::STATUS_UNDER_REVIEW, Dispute::STATUS_RESOLVED, Dispute::STATUS_DISMISSED])],
            'resolution_note' => ['required', 'string', 'max:2000'],
            'job_status' => ['nullable', Rule::in([
                MarketplaceJob::STATUS_IN_PROGRESS,
                MarketplaceJob::STATUS_APPROVED,
                MarketplaceJob::STATUS_CANCELLED,
                MarketplaceJob::STATUS_DISPUTED,
            ])],
        ]);

        $isClosed = in_array($data['status'], [Dispute::STATUS_RESOLVED, Dispute::STATUS_DISMISSED], true);

        $dispute->update([
            'status' => $data['status'],
            'resolution_note' => $data['resolution_note'],
            'resolved_by' => $isClosed ? $request->user()->id : null,
            'resolved_at' => $isClosed ? now() : null,
        ]);

        $job = $dispute->job;
        if ($job && ! empty($data['job_status'])) {
            $job->update([
                'status' => $data['job_status'],
                'approved_at' => $data['job_status'] === MarketplaceJob::STATUS_APPROVED ? ($job->approved_at ?? now()) : $job->approved_at,
            ]);
        }

        if ($job) {
            $summary = "Dispute on \"{$job->title}\" marked {$dispute->statusLabel()}: {$data['resolution_note']}";
            $job->seller?->notify(new AppNotification('Dispute updated', $summary, route('marketplace.jobs.show', $job, false), 'info'));
            $job->designer?->notify(new AppNotification('Dispute updated', $summary, route('marketplace.jobs.show', $job, false), 'info'));
        }

        return back()->with('success', "Dispute #{$dispute->id} updated to {$dispute->statusLabel()}.");
    }

    /** Feature 17: platform-wide analytics overview. */
    public function analytics(): View
    {
        $roleCounts = User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $planBreakdown = Plan::orderBy('sort_order')->get()->map(function (Plan $plan) {
            return [
                'name' => $plan->name,
                'price' => $plan->price,
                'active_count' => Subscription::where('plan_id', $plan->id)->where('status', Subscription::STATUS_ACTIVE)->count(),
            ];
        });

        $avgTicketRating = SupportTicket::whereNotNull('rating')->avg('rating');

        return view('admin.analytics', [
            'roleCounts' => $roleCounts,
            'totalUsers' => User::count(),
            'activeUsers' => User::where('is_active', true)->count(),
            'suspendedUsers' => User::where('is_active', false)->count(),
            'platformRevenue' => (int) Payment::where('status', Payment::STATUS_PAID)->sum('amount'),
            'paidPayments' => Payment::where('status', Payment::STATUS_PAID)->count(),
            'sellerGmv' => (int) Order::where('status', '!=', Order::STATUS_CANCELLED)->sum('total'),
            'totalOrders' => Order::count(),
            'totalProducts' => Product::count(),
            'totalBrandKits' => BrandKit::count(),
            'totalPosts' => Post::count(),
            'creditsSpent' => (int) abs(CreditTransaction::where('amount', '<', 0)->sum('amount')),
            'totalJobs' => MarketplaceJob::count(),
            'approvedJobs' => MarketplaceJob::where('status', MarketplaceJob::STATUS_APPROVED)->count(),
            'openDisputes' => Dispute::whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW])->count(),
            'openTickets' => SupportTicket::whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_IN_PROGRESS])->count(),
            'avgTicketRating' => $avgTicketRating !== null ? round((float) $avgTicketRating, 1) : null,
            'planBreakdown' => $planBreakdown,
        ]);
    }

    /** Feature 17: edit subscription pricing tiers and plan limits. */
    public function plans(): View
    {
        return view('admin.plans', [
            'plans' => Plan::orderBy('sort_order')->get(),
        ]);
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'monthly_credits' => ['required', 'integer', 'min:0', 'max:1000000'],
            'team_limit' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'brand_kit_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'features_text' => ['nullable', 'string', 'max:2000'],
        ]);

        $features = collect(preg_split('/\r\n|\r|\n/', (string) ($data['features_text'] ?? '')) ?: [])
            ->map(fn ($line) => trim(ltrim($line, "-*• \t")))
            ->filter()
            ->values()
            ->all();

        $plan->update([
            'name' => $data['name'],
            'price' => (int) $data['price'],
            'monthly_credits' => (int) $data['monthly_credits'],
            'team_limit' => filled($data['team_limit'] ?? null) ? (int) $data['team_limit'] : null,
            'brand_kit_limit' => filled($data['brand_kit_limit'] ?? null) ? (int) $data['brand_kit_limit'] : null,
            'features' => $features,
        ]);

        return redirect()->route('admin.plans')->with('success', "{$plan->name} plan pricing & limits updated.");
    }
}
