<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Carbon;

/**
 * Data dasbor Admin varian Kaca (DESIGN.md, amandemen FND v12).
 * Mengorkestrasi antrean, Sungai Order, dan telemetri dari builder terpisah.
 */
final class AdminKaca
{
    /**
     * @param  array<string, mixed>  $admin  hasil DashboardService::admin()
     * @return array<string, mixed>
     */
    public function build(array $admin, ?Carbon $now = null): array
    {
        $now ??= Carbon::now('Asia/Jakarta');
        $support = new AdminKacaSupport;
        $queue = (new AdminKacaQueueBuilder($support))->build($admin['queue'], $now);
        $river = (new AdminKacaRiverBuilder($support))->build($admin['flow']);
        $telemetry = new AdminKacaTelemetryBuilder($support);

        return [
            'now' => [
                'label' => $support->dayName($now).', '.$now->format('j').' '.$support->monthShort($now).' '.$now->format('Y'),
                'time' => $now->format('H:i'),
                'hour' => (int) $now->format('G') + (int) $now->format('i') / 60,
            ],
            'summary' => [
                'running' => $river['active_total'],
                'pending' => count($queue),
                'stuck' => $river['stuck'],
            ],
            'periods' => $telemetry->periods(),
            'queue' => $queue,
            'hourly' => $telemetry->hourly($now),
            'river' => $river,
            'regions' => $telemetry->regions(),
            'aging' => $telemetry->aging($now),
            'activity' => $telemetry->activity(),
            'inspectors' => $telemetry->inspectorLoad(),
            'materials' => $telemetry->materials($admin['materials']),
            'impact' => $telemetry->impact($admin['metrics']),
        ];
    }
}
