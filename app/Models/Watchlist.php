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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id_user', 'id_user');
    }
}
