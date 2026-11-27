<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Payment;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $this->generateDueNotifications($user);

        $activeProjects = Project::query()
            ->visibleTo($user)
            ->where('status', '<>', 'cancelled')
            ->with('payments')
            ->get();

        $counts = [
            'total'       => $activeProjects->count(),
            'pending'     => 0,
            'in_progress' => 0,
            'completed'   => 0,
            'cancelled'   => Project::query()->visibleTo($user)->where('status', 'cancelled')->count(),
        ];

        $totalValue = 0.0;
        $receivable = 0.0;
        $paymentsByProject = [];

        foreach ($activeProjects as $project) {
            if ($project->status === 'pending') {
                $counts['pending']++;
            } elseif (in_array($project->current_stage, ['production', 'qc', 'ready', 'shipped'], true)) {
                $counts['in_progress']++;
            } elseif ($project->status === 'completed') {
                $counts['completed']++;
            }

            $paymentsByProject[$project->id] = $project->payments;
            $summary = settlement_summary($project, $project->payments);
            $totalValue += $summary['total'];
            $receivable += $summary['outstanding'];
        }

        // 12-month revenue chart
        $chart = [];
        $start = Carbon::now()->startOfMonth()->subMonths(11);
        for ($i = 0; $i < 12; $i++) {
            $month = $start->copy()->addMonths($i);
            $chart[$month->format('Y-m')] = [
                'label' => $month->format('M'),
                'value' => 0.0,
            ];
        }

        foreach ($activeProjects as $project) {
            $dateStr = $project->po_date ?: ($project->created_at ? $project->created_at->format('Y-m-d') : null);
            if ($dateStr && $dateStr >= $start->format('Y-m-d')) {
                $ym = substr($dateStr, 0, 7);
                if (isset($chart[$ym])) {
                    $chart[$ym]['value'] += (float) $project->total_payment_exclude_ppn;
                }
            }
        }
        $chartMax = max(1, max(array_column($chart, 'value')));

        $recentProjects = Project::query()
            ->visibleTo($user)
            ->where('status', '<>', 'cancelled')
            ->with('payments')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $today = Carbon::today();
        $upcomingDeliveries = Project::query()
            ->visibleTo($user)
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->whereNotNull('delivery_date')
            ->orderBy('delivery_date')
            ->limit(5)
            ->get()
            ->map(function (Project $p) use ($today) {
                $p->days_left = $today->diffInDays(Carbon::parse($p->delivery_date), false);
                return $p;
            });

        $lateDeliveries = $upcomingDeliveries->filter(fn (Project $p) => $p->days_left < 0)->values();

        $settlementReminders = Project::query()
            ->visibleTo($user)
            ->whereNull('pelunasan_10_payment_date')
            ->where('total_payment_exclude_ppn', '>', 0)
            ->whereNotNull('dp_received_at')
            ->where('status', '<>', 'cancelled')
            ->whereNotNull('due_date_settlement')
            ->where('due_date_settlement', '<=', $today->copy()->addDays(3)->format('Y-m-d'))
            ->orderBy('due_date_settlement')
            ->limit(4)
            ->get();

        $pendingProofs = collect();
        if ($user->isAdmin()) {
            $pendingProofs = Payment::query()
                ->where('status', 'waiting')
                ->with('project')
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get();
        }

        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));

        return view('dashboard.index', compact(
            'counts',
            'totalValue',
            'receivable',
            'chart',
            'chartMax',
            'recentProjects',
            'upcomingDeliveries',
            'lateDeliveries',
            'settlementReminders',
            'pendingProofs',
            'greeting'
        ));
    }

    private function generateDueNotifications($user): void
    {
        try {
            $today = Carbon::today();
            $tomorrow = $today->copy()->addDay();

            $dueProjects = Project::query()
                ->visibleTo($user)
                ->whereNotNull('due_date_settlement')
                ->whereNull('pelunasan_10_payment_date')
                ->where('total_payment_exclude_ppn', '>', 0)
                ->where('status', '<>', 'cancelled')
                ->where('due_date_settlement', '<=', $tomorrow->format('Y-m-d'))
                ->get();

            foreach ($dueProjects as $project) {
                $days = $today->diffInDays(Carbon::parse($project->due_date_settlement), false);
                $type = $days <= 0 ? 'settlement_due' : 'settlement_soon';
                $message = $days < 0
                    ? 'Pelunasan 10% proyek ' . $project->project_name . ' (' . $project->project_number . ') telah melewati jatuh tempo ' . abs($days) . ' hari.'
                    : ($days === 0
                        ? 'Pelunasan 10% proyek ' . $project->project_name . ' (' . $project->project_number . ') jatuh tempo hari ini.'
                        : 'Pelunasan 10% proyek ' . $project->project_name . ' (' . $project->project_number . ') jatuh tempo besok.');

                $exists = AppNotification::query()
                    ->where('user_id', $user->id)
                    ->where('type', $type)
                    ->where('project_id', $project->id)
                    ->whereDate('created_at', $today->format('Y-m-d'))
                    ->exists();

                if (!$exists) {
                    notify_user(
                        $user->id,
                        $type,
                        $message,
                        $project->id,
                        'Pengingat Pelunasan',
                        route('pelunasan.index', ['project' => $project->id], false)
                    );
                }
            }
        } catch (\Throwable $e) {
            // Never block dashboard load.
        }
    }
}
