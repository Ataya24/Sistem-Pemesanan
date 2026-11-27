<?php

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/* ============================================================
 * Settings
 * ============================================================ */

if (!function_exists('setting_cache')) {
    /**
     * @return array<string, ?string>
     */
    function &setting_cache(bool $reset = false): array
    {
        static $cache = null;
        if ($reset) {
            $cache = null;
        }
        if ($cache === null) {
            $cache = [];
            try {
                foreach (Setting::query()->get(['key', 'value']) as $row) {
                    $cache[$row->key] = $row->value;
                }
            } catch (Throwable $e) {
                $cache = [];
            }
        }

        return $cache;
    }
}

if (!function_exists('setting')) {
    function setting(string $key, ?string $default = null): ?string
    {
        $cache = &setting_cache();

        return array_key_exists($key, $cache) ? $cache[$key] : $default;
    }
}

if (!function_exists('setting_set')) {
    function setting_set(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        $cache = &setting_cache();
        $cache[$key] = $value;
    }
}

/* ============================================================
 * Money & Tax
 * ============================================================ */

if (!function_exists('ppn_rate')) {
    function ppn_rate(?float $fallback = null): float
    {
        if ($fallback !== null) {
            return $fallback;
        }
        return (float) setting('ppn_rate', '11');
    }
}

if (!function_exists('money_breakdown')) {
    /**
     * @return array{dpp: float, ppn: float, rate: float, total: float}
     */
    function money_breakdown(float $dpp, ?float $rate = null): array
    {
        $rate = $rate ?? ppn_rate();
        $ppn = round($dpp * $rate / 100, 2);

        return [
            'dpp'   => round($dpp, 2),
            'ppn'   => $ppn,
            'rate'  => $rate,
            'total' => round($dpp + $ppn, 2),
        ];
    }
}

if (!function_exists('money_split')) {
    /**
     * @return array{dp: float, settlement: float}
     */
    function money_split(float $grandTotal): array
    {
        $dp = round($grandTotal * 0.9, 2);

        return [
            'dp'         => $dp,
            'settlement' => round($grandTotal - $dp, 2),
        ];
    }
}

if (!function_exists('parse_decimal_rate')) {
    function parse_decimal_rate($value, float $default = 0.0): float
    {
        if (is_string($value)) {
            $value = str_replace([' ', ','], ['', '.'], trim($value));
        }

        return is_numeric($value) ? (float) $value : $default;
    }
}

if (!function_exists('parse_indonesian_float')) {
    function parse_indonesian_float($value, float $default = 0.0): float
    {
        if (is_string($value)) {
            $value = trim($value);
            if (strpos($value, ',') !== false) {
                $value = str_replace(['.', ' '], '', $value);
                $value = str_replace(',', '.', $value);
            } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $value)) {
                $value = str_replace('.', '', $value);
            } else {
                $value = str_replace(' ', '', $value);
            }
        }

        return is_numeric($value) ? (float) $value : $default;
    }
}

if (!function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (!function_exists('rupiah_exact')) {
    function rupiah_exact($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 2, ',', '.');
    }
}

if (!function_exists('terbilang_angka')) {
    function terbilang_angka(int $n): string
    {
        $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($n < 12) {
            return $words[$n];
        }
        if ($n < 20) {
            return terbilang_angka($n - 10) . ' Belas';
        }
        if ($n < 100) {
            return trim(terbilang_angka((int) floor($n / 10)) . ' Puluh ' . terbilang_angka($n % 10));
        }
        if ($n < 200) {
            return trim('Seratus ' . terbilang_angka($n - 100));
        }
        if ($n < 1000) {
            return trim(terbilang_angka((int) floor($n / 100)) . ' Ratus ' . terbilang_angka($n % 100));
        }
        if ($n < 2000) {
            return trim('Seribu ' . terbilang_angka($n - 1000));
        }
        if ($n < 1000000) {
            return trim(terbilang_angka((int) floor($n / 1000)) . ' Ribu ' . terbilang_angka($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(terbilang_angka((int) floor($n / 1000000)) . ' Juta ' . terbilang_angka($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim(terbilang_angka((int) floor($n / 1000000000)) . ' Miliar ' . terbilang_angka($n % 1000000000));
        }

        return trim(terbilang_angka((int) floor($n / 1000000000000)) . ' Triliun ' . terbilang_angka($n % 1000000000000));
    }
}

if (!function_exists('terbilang_rupiah')) {
    function terbilang_rupiah(float $amount): string
    {
        $rounded = (int) round(max(0, $amount));
        if ($rounded === 0) {
            return 'Nol Rupiah';
        }

        return preg_replace('/\s+/', ' ', trim(terbilang_angka($rounded))) . ' Rupiah';
    }
}

/* ============================================================
 * Order Stages
 * ============================================================ */

if (!function_exists('order_stages')) {
    function order_stages(): array
    {
        return [
            'received'   => ['label' => 'Pesanan Diterima', 'icon' => 'inbox'],
            'production' => ['label' => 'Produksi',         'icon' => 'factory'],
            'qc'         => ['label' => 'QC',               'icon' => 'check-badge'],
            'ready'      => ['label' => 'Siap Kirim',       'icon' => 'package'],
            'shipped'    => ['label' => 'Dikirim',          'icon' => 'truck'],
            'completed'  => ['label' => 'Selesai',          'icon' => 'flag'],
        ];
    }
}

if (!function_exists('order_stage_keys')) {
    function order_stage_keys(): array
    {
        return array_keys(order_stages());
    }
}

if (!function_exists('stage_index')) {
    function stage_index(?string $stage): int
    {
        $keys = order_stage_keys();
        $index = array_search($stage ?? 'received', $keys, true);

        return $index === false ? 0 : (int) $index;
    }
}

if (!function_exists('stage_label')) {
    function stage_label(?string $stage): string
    {
        $stages = order_stages();

        return $stages[$stage]['label'] ?? 'Pesanan Diterima';
    }
}

if (!function_exists('stage_key_at')) {
    function stage_key_at(int $index): ?string
    {
        $keys = order_stage_keys();

        return $keys[$index] ?? null;
    }
}

if (!function_exists('stage_to_legacy_status')) {
    function stage_to_legacy_status(string $stage): string
    {
        return match ($stage) {
            'received'   => 'pending',
            'production' => 'in_progress',
            'qc'         => 'in_progress',
            'ready'      => 'in_progress',
            'shipped'    => 'shipping',
            'completed'  => 'completed',
            default      => 'pending',
        };
    }
}

if (!function_exists('set_project_stage')) {
    function set_project_stage(Project $project, string $stage, ?string $note = null, ?int $changedBy = null): void
    {
        if (!in_array($stage, order_stage_keys(), true)) {
            throw new InvalidArgumentException('Tahap tidak valid.');
        }

        DB::transaction(function () use ($project, $stage, $note, $changedBy) {
            $project->update([
                'current_stage' => $stage,
                'status'        => stage_to_legacy_status($stage),
            ]);

            ProjectStage::create([
                'project_id' => $project->id,
                'stage'      => $stage,
                'note'       => $note ?: null,
                'changed_by' => $changedBy ?? Auth::id(),
            ]);
        });
    }
}

/* ============================================================
 * Payment Labels & Settlement Summary
 * ============================================================ */

if (!function_exists('payment_status_labels')) {
    function payment_status_labels(): array
    {
        return [
            'unpaid'   => ['label' => 'Belum Dibayar',       'tone' => 'neutral'],
            'waiting'  => ['label' => 'Menunggu Verifikasi', 'tone' => 'warning'],
            'verified' => ['label' => 'Terverifikasi',       'tone' => 'success'],
            'rejected' => ['label' => 'Ditolak',             'tone' => 'danger'],
        ];
    }
}

if (!function_exists('payment_type_labels')) {
    function payment_type_labels(): array
    {
        return ['dp' => 'DP 90%', 'pelunasan' => 'Pelunasan 10%', 'lunas' => 'Lunas'];
    }
}

if (!function_exists('settlement_summary')) {
    function settlement_summary(Project $project, iterable $payments): array
    {
        $dpp = (float) $project->total_payment_exclude_ppn;
        $rate = $project->ppn_rate !== null ? (float) $project->ppn_rate : ppn_rate();
        $m = money_breakdown($dpp, $rate);

        $verified = 0.0;
        $waiting = 0.0;
        foreach ($payments as $p) {
            $status = is_array($p) ? ($p['status'] ?? '') : ($p->status ?? '');
            $amount = is_array($p) ? (float) ($p['amount'] ?? 0) : (float) ($p->amount ?? 0);
            if ($status === 'verified') {
                $verified += $amount;
            } elseif ($status === 'waiting') {
                $waiting += $amount;
            }
        }

        $fullySettled = (float) ($project->pelunasan_10_percent ?? 0) == 0.0
            && !empty($project->pelunasan_10_payment_date);
        if ($fullySettled && $verified < $m['total']) {
            $verified = $m['total'];
        }

        $outstanding = max(0.0, round($m['total'] - $verified, 2));

        return [
            'total'       => $m['total'],
            'dpp'         => $m['dpp'],
            'ppn'         => $m['ppn'],
            'rate'        => $m['rate'],
            'paid'        => round($verified, 2),
            'waiting'     => round($waiting, 2),
            'outstanding' => $outstanding,
            'settled'     => $outstanding <= 0.01,
        ];
    }
}

/* ============================================================
 * Dates & Formatting
 * ============================================================ */

if (!function_exists('days_until')) {
    function days_until(?string $date): ?int
    {
        if (!$date) {
            return null;
        }
        $target = new DateTimeImmutable(date('Y-m-d', strtotime($date)));
        $now = new DateTimeImmutable(date('Y-m-d'));

        return (int) $now->diff($target)->format('%r%a');
    }
}

if (!function_exists('due_state')) {
    function due_state(?string $date): string
    {
        $days = days_until($date);
        if ($days === null) {
            return 'none';
        }
        if ($days < 0) {
            return 'late';
        }
        if ($days <= 1) {
            return 'soon';
        }

        return 'due';
    }
}

if (!function_exists('format_tanggal_short')) {
    function format_tanggal_short($date): string
    {
        if ($date instanceof \DateTimeInterface) {
            $date = $date->format('Y-m-d');
        }
        if (!$date || $date === '0000-00-00') {
            return '-';
        }
        $bulan = [
            '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun',
            '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
        ];
        $ts = strtotime((string) $date);

        return date('d', $ts) . ' ' . ($bulan[date('m', $ts)] ?? '') . ' ' . date('Y', $ts);
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime($datetime): string
    {
        if ($datetime instanceof \DateTimeInterface) {
            $datetime = $datetime->format('Y-m-d H:i:s');
        }
        if (!$datetime) {
            return '-';
        }
        $ts = strtotime((string) $datetime);

        return format_tanggal_short(date('Y-m-d', $ts)) . ' · ' . date('H:i', $ts);
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $second = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';

        return mb_strtoupper($first . $second) ?: '?';
    }
}

/* ============================================================
 * Activity Logging & In-App Notifications
 * ============================================================ */

if (!function_exists('log_activity')) {
    function log_activity(string $action, ?string $entity = null, ?int $entityId = null, array $meta = []): void
    {
        try {
            ActivityLog::create([
                'user_id'   => Auth::id(),
                'action'    => $action,
                'entity'    => $entity,
                'entity_id' => $entityId,
                'meta'      => $meta ?: null,
            ]);
        } catch (Throwable $e) {
            // Logging must never break the request.
        }
    }
}

if (!function_exists('notify_user')) {
    function notify_user(int $userId, string $type, string $message, ?int $projectId = null, ?string $title = null, ?string $link = null): void
    {
        if ($userId <= 0) {
            return;
        }
        try {
            AppNotification::create([
                'user_id'    => $userId,
                'project_id' => $projectId,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'link'       => $link,
            ]);
        } catch (Throwable $e) {
            // Never block the request.
        }
    }
}

if (!function_exists('notify_admins')) {
    function notify_admins(string $type, string $message, ?int $projectId = null, ?string $title = null, ?string $link = null): void
    {
        try {
            $adminIds = User::query()->where('role', 'admin')->pluck('id');
            foreach ($adminIds as $adminId) {
                notify_user((int) $adminId, $type, $message, $projectId, $title, $link);
            }
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('notify_project_owner')) {
    function notify_project_owner(Project $project, string $type, string $message, ?string $title = null, ?string $link = null): void
    {
        if (!$project->customer_id) {
            return;
        }
        try {
            $userIds = User::query()
                ->where('customer_id', $project->customer_id)
                ->where('role', 'user')
                ->pluck('id');
            foreach ($userIds as $uid) {
                notify_user((int) $uid, $type, $message, $project->id, $title, $link);
            }
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('notification_icon')) {
    function notification_icon(string $type): string
    {
        return match ($type) {
            'payment_uploaded' => 'upload',
            'payment_verified' => 'check-badge',
            'payment_rejected' => 'alert',
            'settlement_soon'  => 'clock',
            'settlement_due'   => 'alert',
            'stage_changed'    => 'truck',
            'project_created'  => 'folder',
            default            => 'bell',
        };
    }
}

/* ============================================================
 * UI Presentation Helpers (preserving exact Teknopro design)
 * ============================================================ */

if (!function_exists('icon')) {
    function icon(string $name, string $class = 'icon'): string
    {
        $paths = [
            'home'          => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
            'grid'          => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'folder'        => '<path d="M3 7a2 2 0 0 1 2-2h3.5l2 2H19a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
            'plus'          => '<path d="M12 5v14M5 12h14"/>',
            'users'         => '<path d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19"/><circle cx="10" cy="8" r="3.2"/><path d="M18 14.2a3.5 3.5 0 0 1 2 3.3V19"/><path d="M16.2 5.2a3.2 3.2 0 0 1 0 5.6"/>',
            'user'          => '<circle cx="12" cy="8" r="3.4"/><path d="M5 20v-1.2A5.8 5.8 0 0 1 10.8 13h2.4A5.8 5.8 0 0 1 19 18.8V20"/>',
            'wallet'        => '<rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1.2"/>',
            'truck'         => '<path d="M3 7h10v9H3z"/><path d="M13 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
            'inbox'         => '<path d="M3 13h5l1.5 2.5h5L16 13h5"/><path d="M4.5 5h15l1.5 8v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5z"/>',
            'factory'       => '<path d="M3 20V10l5 3V10l5 3V8l6 4v8z"/><path d="M3 20h18"/>',
            'check-badge'   => '<path d="M12 3l2.2 1.6 2.7-.3 1 2.5 2.4 1.3-.6 2.7.6 2.7-2.4 1.3-1 2.5-2.7-.3L12 21l-2.2-1.6-2.7.3-1-2.5L3.7 16l.6-2.7L3.7 10l2.4-1.3 1-2.5 2.7.3z"/><path d="M9 12.4l2 2 4-4"/>',
            'package'       => '<path d="M21 8.5 12 4 3 8.5v7L12 20l9-4.5z"/><path d="M3 8.5 12 13l9-4.5"/><path d="M12 13v7"/>',
            'flag'          => '<path d="M6 21V4h11l-2 3.5L17 11H6"/>',
            'search'        => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
            'filter'        => '<path d="M4 6h16"/><path d="M7 12h10"/><path d="M10 18h4"/>',
            'download'      => '<path d="M12 4v10"/><path d="M8 11l4 4 4-4"/><path d="M5 19h14"/>',
            'pencil'        => '<path d="M4 20h4l10-10-4-4L4 16z"/><path d="M14 6l4 4"/>',
            'trash'         => '<path d="M5 7h14"/><path d="M9 7V5h6v2"/><path d="M7 7l1 13h8l1-13"/>',
            'eye'           => '<path d="M2.5 12S6 6.5 12 6.5S21.5 12 21.5 12S18 17.5 12 17.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
            'bell'          => '<path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 19a2 2 0 0 0 4 0"/>',
            'logout'        => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 12H3"/><path d="M6.5 8.5 3 12l3.5 3.5"/>',
            'chevron-down'  => '<path d="M6 9.5 12 15l6-5.5"/>',
            'chevron-right' => '<path d="M9.5 6 15 12l-5.5 6"/>',
            'chevron-left'  => '<path d="M14.5 6 9 12l5.5 6"/>',
            'menu'          => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
            'close'         => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
            'file'          => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
            'file-pdf'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M8.5 17v-3h1.2a1 1 0 0 1 0 2H8.5"/><path d="M12.8 14h1a1.6 1.6 0 0 1 1.7 1.5A1.6 1.6 0 0 1 13.8 17h-1z"/>',
            'upload'        => '<path d="M12 20V9"/><path d="M8 12l4-4 4 4"/><path d="M5 4h14"/>',
            'image'         => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="M4.5 17.5 10 12l3.5 3 2.5-2.5 4 4"/>',
            'clock'         => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
            'chart'         => '<path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 16v-5"/><path d="M12.5 16V8"/><path d="M17 16v-3"/>',
            'alert'         => '<path d="M12 4 2.8 20h18.4z"/><path d="M12 10v4.5"/><circle cx="12" cy="17.5" r=".6"/>',
            'info'          => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.5"/><circle cx="12" cy="8.2" r=".6"/>',
            'check'         => '<path d="M5 12.5 10 17.5 19 7"/>',
            'receipt'       => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6"/><path d="M9 12h6"/>',
            'settings'      => '<circle cx="12" cy="12" r="3"/><path d="M12 3v2.2M12 18.8V21M3 12h2.2M18.8 12H21M5.6 5.6l1.6 1.6M16.8 16.8l1.6 1.6M18.4 5.6l-1.6 1.6M7.2 16.8l-1.6 1.6"/>',
            'shield'        => '<path d="M12 3l7 3v6c0 4.2-2.9 7.6-7 9-4.1-1.4-7-4.8-7-9V6z"/><path d="M9.2 12.2 11.2 14.2 15 10.4"/>',
            'coins'         => '<ellipse cx="12" cy="6.5" rx="7" ry="3"/><path d="M5 6.5v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"/><path d="M5 11.5v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"/>',
            'arrow-left'    => '<path d="M19 12H5"/><path d="M11 6l-6 6 6 6"/>',
            'arrow-right'   => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
            'refresh'       => '<path d="M20 11A8 8 0 0 0 6.3 6.3L4 8.5"/><path d="M4 5v4h4"/><path d="M4 13a8 8 0 0 0 13.7 4.7L20 15.5"/><path d="M20 19v-4h-4"/>',
            'x'             => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
            'history'       => '<path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1"/><path d="M3.5 5v4.5H8"/><path d="M12 8v4.5l3 1.8"/>',
            'building'      => '<path d="M4 21V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v15"/><path d="M14 11h4a2 2 0 0 1 2 2v8"/><path d="M7 8h4M7 12h4M7 16h4M17 15h1"/>',
            'list'          => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4.5" cy="6" r="1.1"/><circle cx="4.5" cy="12" r="1.1"/><circle cx="4.5" cy="18" r="1.1"/>',
        ];

        $body = $paths[$name] ?? $paths['info'];

        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" '
            . 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" '
            . 'aria-hidden="true" focusable="false">' . $body . '</svg>';
    }
}

if (!function_exists('badge')) {
    function badge(string $label, string $tone = 'neutral', bool $dot = true): string
    {
        return '<span class="badge badge--' . e($tone) . '">'
            . ($dot ? '<span class="badge__dot"></span>' : '')
            . e($label) . '</span>';
    }
}

if (!function_exists('stage_badge')) {
    function stage_badge(?string $stage, ?string $legacyStatus = null): string
    {
        if ($legacyStatus === 'cancelled') {
            return badge('Dibatalkan', 'danger');
        }
        $stage = $stage ?? 'received';
        $tone = match ($stage) {
            'received', 'production' => 'warning',
            'qc', 'ready', 'shipped' => 'info',
            'completed'              => 'success',
            default                  => 'neutral',
        };

        return badge(stage_label($stage), $tone);
    }
}

if (!function_exists('payment_badge')) {
    function payment_badge(?string $status): string
    {
        $map = payment_status_labels();
        $entry = $map[$status ?? 'unpaid'] ?? $map['unpaid'];

        return badge($entry['label'], $entry['tone']);
    }
}

if (!function_exists('role_badge')) {
    function role_badge(?string $role): string
    {
        $isAdmin = ($role ?? 'user') === 'admin';

        return badge($isAdmin ? 'Admin' : 'User', $isAdmin ? 'accent' : 'neutral');
    }
}

if (!function_exists('due_badge')) {
    function due_badge(?string $date, bool $settled = false): string
    {
        if ($settled) {
            return badge('Lunas', 'success');
        }
        $state = due_state($date);

        return match ($state) {
            'late'  => badge('Terlambat ' . abs((int) days_until($date)) . ' hari', 'danger'),
            'soon'  => badge((int) days_until($date) === 0 ? 'Jatuh tempo hari ini' : 'Jatuh tempo besok', 'warning'),
            'due'   => badge('Jatuh tempo ' . format_tanggal_short($date), 'info'),
            default => badge('Belum dijadwalkan', 'neutral'),
        };
    }
}

if (!function_exists('btn')) {
    function btn(string $label, string $href = '', string $variant = 'primary', array $opts = []): string
    {
        $classes = 'btn btn--' . $variant;
        if (!empty($opts['class'])) {
            $classes .= ' ' . $opts['class'];
        }
        $iconHtml = !empty($opts['icon']) ? icon($opts['icon'], 'btn__icon') : '';
        $attrs = '';
        foreach (($opts['attrs'] ?? []) as $k => $v) {
            $attrs .= ' ' . $k . '="' . e((string) $v) . '"';
        }
        if (!empty($opts['title'])) {
            $attrs .= ' title="' . e($opts['title']) . '"';
        }

        if ($href === '') {
            return '<button type="' . ($opts['type'] ?? 'submit') . '" class="' . $classes . '"' . $attrs . '>'
                . $iconHtml . '<span>' . e($label) . '</span></button>';
        }

        return '<a href="' . e($href) . '" class="' . $classes . '"' . $attrs . '>'
            . $iconHtml . '<span>' . e($label) . '</span></a>';
    }
}

if (!function_exists('icon_btn')) {
    function icon_btn(string $iconName, string $href, string $title, string $extraClass = ''): string
    {
        return '<a href="' . e($href) . '" class="icon-btn ' . e($extraClass) . '" '
            . 'title="' . e($title) . '" aria-label="' . e($title) . '">'
            . icon($iconName, 'icon-btn__icon') . '</a>';
    }
}

if (!function_exists('action_menu')) {
    function action_menu(array $items): string
    {
        if (!$items) {
            return '<span class="text-muted">-</span>';
        }

        $html = '<div class="menu" data-menu><button type="button" class="icon-btn menu__trigger" '
            . 'aria-haspopup="true" aria-expanded="false" title="Aksi" aria-label="Aksi lainnya">'
            . icon('chevron-down', 'icon-btn__icon') . '</button><div class="menu__panel" role="menu">';

        foreach ($items as $item) {
            $danger = !empty($item['danger']) ? ' is-danger' : '';
            $iconHtml = !empty($item['icon']) ? icon($item['icon'], 'menu__icon') : '';
            $label = e($item['label']);

            if (!empty($item['post'])) {
                $confirmAttr = !empty($item['confirm']) ? ' data-confirm="' . e($item['confirm']) . '"' : '';
                $hidden = '';
                if (!empty($item['method']) && strtoupper($item['method']) !== 'POST') {
                    $hidden .= '<input type="hidden" name="_method" value="' . e(strtoupper($item['method'])) . '">';
                }
                foreach (($item['fields'] ?? []) as $fname => $fvalue) {
                    $hidden .= '<input type="hidden" name="' . e((string) $fname) . '" value="' . e((string) $fvalue) . '">';
                }
                $html .= '<form method="POST" action="' . e($item['post']) . '" class="menu__form"' . $confirmAttr . '>'
                    . '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">'
                    . $hidden
                    . '<button type="submit" class="menu__item' . $danger . '" role="menuitem">' . $iconHtml . $label . '</button>'
                    . '</form>';
            } else {
                $target = !empty($item['target']) ? ' target="' . e($item['target']) . '"' : '';
                $confirmAttr = !empty($item['confirm']) ? ' data-confirm="' . e($item['confirm']) . '"' : '';
                $html .= '<a href="' . e($item['href'] ?? '#') . '" class="menu__item' . $danger . '" role="menuitem"'
                    . $target . $confirmAttr . '>' . $iconHtml . $label . '</a>';
            }
        }

        return $html . '</div></div>';
    }
}

if (!function_exists('section_head')) {
    function section_head(string $title, string $subtitle = '', string $right = ''): string
    {
        $html = '<header class="card__head"><div><h2 class="card__title">' . e($title) . '</h2>';
        if ($subtitle !== '') {
            $html .= '<p class="card__subtitle">' . e($subtitle) . '</p>';
        }
        $html .= '</div>';
        if ($right !== '') {
            $html .= '<div class="card__actions">' . $right . '</div>';
        }

        return $html . '</header>';
    }
}

if (!function_exists('empty_state')) {
    function empty_state(string $title, string $description = '', string $actionHtml = '', string $iconName = 'inbox'): string
    {
        return '<div class="empty-state">'
            . '<span class="empty-state__icon">' . icon($iconName, 'empty-state__svg') . '</span>'
            . '<h3 class="empty-state__title">' . e($title) . '</h3>'
            . ($description !== '' ? '<p class="empty-state__text">' . e($description) . '</p>' : '')
            . ($actionHtml !== '' ? '<div class="empty-state__action">' . $actionHtml . '</div>' : '')
            . '</div>';
    }
}

if (!function_exists('stat_card')) {
    function stat_card(string $label, string $value, string $iconName = 'chart', array $opts = []): string
    {
        $tone = $opts['tone'] ?? 'accent';
        $hint = $opts['hint'] ?? '';
        $href = $opts['href'] ?? '';

        $inner = '<span class="stat__icon stat__icon--' . e($tone) . '">' . icon($iconName, 'stat__svg') . '</span>'
            . '<span class="stat__label">' . e($label) . '</span>'
            . '<span class="stat__value font-heading tabular">' . e($value) . '</span>'
            . ($hint !== '' ? '<span class="stat__hint">' . e($hint) . '</span>' : '');

        if ($href !== '') {
            return '<a class="stat stat--link" href="' . e($href) . '">' . $inner . '</a>';
        }

        return '<div class="stat">' . $inner . '</div>';
    }
}

if (!function_exists('order_timeline')) {
    function order_timeline(?string $currentStage, iterable $history = [], bool $compact = false): string
    {
        $stages = order_stages();
        $currentIndex = stage_index($currentStage);

        $meta = [];
        foreach ($history as $row) {
            $stageKey = is_array($row) ? $row['stage'] : $row->stage;
            $meta[$stageKey] = $row;
        }

        $html = '<ol class="timeline' . ($compact ? ' timeline--compact' : '') . '">';
        $i = 0;
        foreach ($stages as $key => $info) {
            $state = $i < $currentIndex ? 'done' : ($i === $currentIndex ? 'current' : 'todo');
            $row = $meta[$key] ?? null;

            $html .= '<li class="timeline__item timeline__item--' . $state . '">';
            $html .= '<span class="timeline__marker">';
            $html .= $state === 'done' ? icon('check', 'timeline__icon') : icon($info['icon'], 'timeline__icon');
            $html .= '</span>';
            $html .= '<div class="timeline__body">';
            $html .= '<span class="timeline__label">' . e($info['label']) . '</span>';

            if (!$compact) {
                $createdAt = is_array($row) ? ($row['created_at'] ?? null) : ($row->created_at ?? null);
                $fullName = is_array($row) ? ($row['full_name'] ?? null) : ($row->changer->full_name ?? null);
                $note = is_array($row) ? ($row['note'] ?? null) : ($row->note ?? null);

                if ($row && !empty($createdAt)) {
                    $html .= '<span class="timeline__meta">' . e(format_datetime($createdAt));
                    if (!empty($fullName)) {
                        $html .= ' · ' . e($fullName);
                    }
                    $html .= '</span>';
                } elseif ($state === 'todo') {
                    $html .= '<span class="timeline__meta timeline__meta--muted">Menunggu</span>';
                }
                if ($row && !empty($note)) {
                    $html .= '<span class="timeline__note">' . e($note) . '</span>';
                }
            }

            $html .= '</div></li>';
            $i++;
        }

        return $html . '</ol>';
    }
}

if (!function_exists('money_summary')) {
    function money_summary(float $dpp, ?float $rate = null, array $extraRows = [], string $grandLabel = 'Total Tagihan'): string
    {
        $m = money_breakdown($dpp, $rate);

        $html = '<dl class="money">';
        $html .= '<div class="money__row"><dt>DPP (dasar pengenaan pajak)</dt><dd class="tabular">' . rupiah($m['dpp']) . '</dd></div>';
        $html .= '<div class="money__row"><dt>PPN ' . rtrim(rtrim(number_format($m['rate'], 2, ',', '.'), '0'), ',') . '%</dt><dd class="tabular">' . rupiah($m['ppn']) . '</dd></div>';

        foreach ($extraRows as $row) {
            $cls = !empty($row['muted']) ? ' money__row--muted' : '';
            $html .= '<div class="money__row' . $cls . '"><dt>' . e($row['label']) . '</dt>'
                . '<dd class="tabular">' . $row['value'] . '</dd></div>';
        }

        $html .= '<div class="money__row money__row--total"><dt>' . e($grandLabel) . '</dt>'
            . '<dd class="tabular">' . rupiah($m['total']) . '</dd></div>';

        return $html . '</dl>';
    }
}

if (!function_exists('page_head')) {
    function page_head(string $title, string $subtitle = '', string $actionsHtml = ''): string
    {
        $html = '<div class="page-head"><div class="page-head__titles">';
        $html .= '<h1 class="page-head__title">' . e($title) . '</h1>';
        if ($subtitle !== '') {
            $html .= '<p class="page-head__subtitle">' . e($subtitle) . '</p>';
        }
        $html .= '</div>';
        if ($actionsHtml !== '') {
            $html .= '<div class="page-head__actions">' . $actionsHtml . '</div>';
        }

        return $html . '</div>';
    }
}
