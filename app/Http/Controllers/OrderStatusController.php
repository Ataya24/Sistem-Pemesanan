<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderStatusController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $projectId = (int) $request->query('project', 0);
        $stageFilter = (string) $request->query('stage', '');

        if ($projectId > 0) {
            $project = Project::query()
                ->with(['customer', 'stages.changer', 'payments'])
                ->find($projectId);

            if (!$project || !$user->canAccessProject($project)) {
                return redirect()->route('order-status.index')
                    ->with('error', 'Proyek tidak ditemukan atau Anda tidak memiliki akses.');
            }

            $projects = collect([$project]);
            $stageCounts = [];
            $allCount = 1;
        } else {
            $query = Project::query()
                ->visibleTo($user)
                ->where('status', '<>', 'cancelled')
                ->with(['customer', 'stages.changer', 'payments']);

            if ($stageFilter !== '' && in_array($stageFilter, order_stage_keys(), true)) {
                $query->where('current_stage', $stageFilter);
            }

            $projects = $query->orderByDesc('id')->get();

            $stageCounts = Project::query()
                ->visibleTo($user)
                ->where('status', '<>', 'cancelled')
                ->select('current_stage', DB::raw('COUNT(*) as n'))
                ->groupBy('current_stage')
                ->pluck('n', 'current_stage')
                ->map(fn ($v) => (int) $v)
                ->all();
            $allCount = array_sum($stageCounts);
        }

        return view('order-status.index', compact(
            'projects',
            'projectId',
            'stageFilter',
            'stageCounts',
            'allCount'
        ));
    }

    public function confirmReceipt(Request $request): RedirectResponse
    {
        $projectId = (int) $request->input('project_id', 0);
        $project = Project::query()->find($projectId);

        if (!$project || !$request->user()->canAccessProject($project)) {
            return redirect()->route('order-status.index')
                ->with('error', 'Proyek tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($project->current_stage !== 'shipped') {
            return redirect()->route('order-status.index', ['project' => $project->id])
                ->with('error', 'Pesanan belum dalam tahap pengiriman.');
        }

        $actor = $request->user();
        $byAdmin = $actor->isAdmin();

        set_project_stage(
            $project,
            'completed',
            $byAdmin ? 'Ditandai selesai oleh admin.' : 'Dikonfirmasi diterima oleh customer.',
            $actor->id
        );

        log_activity('stage_changed', 'project', $project->id, [
            'from' => 'shipped',
            'to'   => 'completed',
            'by'   => $byAdmin ? 'admin' : 'customer',
        ]);

        if (!$byAdmin) {
            notify_admins(
                'stage_changed',
                'Customer mengonfirmasi pesanan ' . $project->project_number . ' telah diterima.',
                $project->id,
                'Pesanan Diterima Customer',
                route('projects.show', $project, false)
            );
        }

        return redirect()->route('order-status.index', ['project' => $project->id])
            ->with('success', 'Terima kasih! Pesanan ditandai selesai.');
    }
}
