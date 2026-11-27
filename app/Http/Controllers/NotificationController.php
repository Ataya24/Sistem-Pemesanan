<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $filter = (string) $request->query('filter', 'all');

        $query = AppNotification::query()->where('user_id', $userId);
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->orderByDesc('created_at')->orderByDesc('id')->limit(200)->get();
        $unread = AppNotification::query()->where('user_id', $userId)->whereNull('read_at')->count();

        return view('notifications.index', compact('notifications', 'unread', 'filter'));
    }

    public function handleAction(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;
        $action = (string) $request->input('action', '');

        if ($action === 'read_all') {
            AppNotification::query()
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return redirect()->route('notifications.index')
                ->with('success', 'Semua notifikasi ditandai sudah dibaca.');
        }

        if ($action === 'read') {
            $id = (int) $request->input('id', 0);
            AppNotification::query()
                ->where('id', $id)
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return redirect()->route('notifications.index');
        }

        if ($action === 'clear') {
            AppNotification::query()->where('user_id', $userId)->delete();
            log_activity('notifications_cleared', 'user', $userId);

            return redirect()->route('notifications.index')
                ->with('success', 'Semua notifikasi dihapus.');
        }

        return redirect()->route('notifications.index');
    }

    public function goto(Request $request, AppNotification $notification): RedirectResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            return redirect()->route('dashboard');
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        $link = trim((string) ($notification->link ?? ''));
        if ($link !== '' && $this->isSafeInternalUrl($link)) {
            return redirect($link);
        }

        if ($notification->project_id) {
            return redirect()->route('projects.show', $notification->project_id);
        }

        return redirect()->route('dashboard');
    }

    private function isSafeInternalUrl(string $url): bool
    {
        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//') && !str_starts_with($url, '/\\');
        }

        $parsed = parse_url($url);
        $app = parse_url(url('/'));
        if (!$parsed || !$app) {
            return false;
        }

        return ($parsed['scheme'] ?? null) === ($app['scheme'] ?? null)
            && ($parsed['host'] ?? null) === ($app['host'] ?? null)
            && ($parsed['port'] ?? null) === ($app['port'] ?? null)
            && !isset($parsed['user'], $parsed['pass']);
    }
}
