<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountIssuer
{
    public const ROLES = ['BUYER' => 'Buyer', 'SELLER' => 'Seller', 'INSPECTOR' => 'Inspector'];

    public function create(User $actor, string $name, string $email, string $role, ?string $ip): User
    {
        return DB::transaction(function () use ($actor, $name, $email, $role, $ip): User {
            $account = User::create([
                'nama' => $name,
                'email' => $email,
                'role' => $role,
                'status' => 'AKTIF',
            ]);

            DB::table('audit_logs')->insert([
                'waktu' => now(),
                'users_id_user' => $actor->id_user,
                'aksi' => 'AKUN_DITERBITKAN',
                'auditable_type' => 'users',
                'auditable_id' => $account->id_user,
                'nilai_baru' => json_encode(['role' => $role, 'status' => $account->status]),
                'ip_address' => $ip,
            ]);

            return $account;
        });
    }
}
