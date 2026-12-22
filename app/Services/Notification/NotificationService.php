<?php

namespace App\Services\Notification;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

class NotificationService
{
    /**
     * Mengirim notifikasi dalam aplikasi ke pengguna dan mencatatnya di tabel `notifications`.
     *
     * @param  array<string, mixed>  $payload
     * @return int ID notifikasi yang dibuat
     */
    public function send(int $userId, string $jenis, array $payload): int
    {
        return DB::table('notifications')->insertGetId([
            'jenis' => $jenis,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'users_id_user' => $userId,
        ]);
    }

    /** @return LengthAwarePaginator<int, stdClass> */
    public function inbox(int $userId): LengthAwarePaginator
    {
        return $this->forUser($userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id_notification')
            ->paginate(20);
    }

    public function markRead(int $userId, int $notificationId): void
    {
        $notification = $this->forUser($userId)->where('id_notification', $notificationId);
        abort_unless($notification->exists(), 404);

        $notification->whereNull('read_at')->update(['read_at' => now()]);
    }

    private function forUser(int $userId): Builder
    {
        return DB::table('notifications')->where('users_id_user', $userId);
    }
}
