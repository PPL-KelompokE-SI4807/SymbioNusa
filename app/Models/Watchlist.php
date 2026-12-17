<?php

namespace App\Models;

use Database\Factories\WatchlistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $users_id_user
 * @property array<string, mixed>|null $kriteria
 * @property bool|null $aktif
 */
class Watchlist extends Model
{
    /** @use HasFactory<WatchlistFactory> */
    use HasFactory;

    protected $table = 'watchlists';

    protected $primaryKey = 'id_watchlist';

    public $timestamps = false;

    protected $fillable = ['users_id_user', 'kriteria', 'aktif'];

    protected function casts(): array
    {
        return ['kriteria' => 'array', 'aktif' => 'boolean'];
    }

    /** @return array<string, mixed> */
    public function criteria(): array
    {
        $criteria = $this->kriteria ?? [];
        foreach (['lokasi' => 'wilayah', 'harga_maks' => 'harga_max', 'volume_min_kg' => 'volume_min'] as $old => $key) {
            if (isset($criteria[$old])) {
                $criteria[$key] ??= $criteria[$old];
                unset($criteria[$old]);
            }
        }

        return $criteria;
    }

    /** @return list<int> */
    public function categoryIds(): array
    {
        return array_values(array_map('intval', (array) ($this->kriteria['kategori'] ?? [])));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id_user', 'id_user');
    }
}
