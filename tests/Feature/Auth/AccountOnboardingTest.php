<?php

namespace Tests\Feature\Auth;

use App\Models\Category;
use App\Models\Company;
use App\Models\User;
use App\Services\Auth\PasswordLinkSender;
use App\Services\Inspector\InspectorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AccountOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_active_admin_can_issue_or_resend_accounts(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get(route('admin.accounts.create'))->assertRedirect(route('login'));

        foreach (['BUYER', 'SELLER', 'INSPECTOR', 'ADMIN'] as $role) {
            $user = User::factory()->create(['role' => $role, 'status' => $role === 'ADMIN' ? 'NONAKTIF' : 'AKTIF']);
            $this->actingAs($user)->get(route('admin.accounts.create'))->assertForbidden();
            $this->post(route('admin.accounts.store'))->assertForbidden();
            $this->post(route('admin.accounts.resend'))->assertForbidden();
        }
    }

    public function test_admin_cannot_issue_admin_accounts_or_reuse_an_email(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'nama' => 'Akun Uji', 'email' => 'invalid-role@example.test', 'role' => 'ADMIN',
        ])->assertSessionHasErrors('role');
        $this->post(route('admin.accounts.store'), [
            'nama' => 'Akun Uji', 'email' => strtoupper($admin->email), 'role' => 'BUYER',
        ])->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public static function companyRoles(): array
    {
        return [
            'buyer' => ['BUYER', 'DOKUMEN_PEMANFAATAN', 'buyer.demands'],
            'seller' => ['SELLER', 'SURAT_NON_B3', 'seller.listings'],
        ];
    }

    #[DataProvider('companyRoles')]
    public function test_new_partner_receives_email_sets_password_and_completes_verification(string $role, string $document, string $publicationRoute): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $account = $this->issue($admin, $role);
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'AKUN_DITERBITKAN',
            'auditable_type' => 'users',
            'auditable_id' => $account->id_user,
            'users_id_user' => $admin->id_user,
        ]);
        $this->assertNull($account->password_hash);
        $this->assertNull($account->id_company);

        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($account->email, $message->getTo()[0]->getAddress());
        $this->assertSame('Siapkan akun SymbioNusa Anda', $message->getSubject());
        $body = $message->getTextBody();
        $this->assertMatchesRegularExpression('~/reset-password/[^?\s]+\?email=[^\s]+~', $body);
        preg_match('~(/reset-password/([^?\s]+)\?email=[^\s]+)~', $body, $link);

        $this->post(route('logout'));
        $credentials = ['email' => $account->email, 'password' => 'sandi-awal-sintetis'];
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
        $this->get($link[1])->assertOk();
        $reset = $credentials + ['token' => $link[2], 'password_confirmation' => $credentials['password']];
        $this->post(route('password.store'), $reset)->assertRedirect(route('login'));
        $this->post(route('password.store'), $reset)->assertSessionHasErrors('email');
        $this->post(route('login.store'), $credentials)->assertRedirect();
        $this->assertAuthenticatedAs($account);

        $this->get(route('companies.edit'))->assertOk();
        $this->put(route('companies.update'), [
            'nama' => 'PT Mitra Uji '.$role,
            'tipe' => $role,
            'nib' => $role === 'BUYER' ? '9000012345678' : '9000012345679',
            'alamat' => 'Jalan Industri Uji',
            'kontak' => '081234567890',
            'tos_accepted' => '1',
        ])->assertRedirect(route('companies.edit'))->assertSessionHasNoErrors();

        $company = $account->fresh()->company;
        $this->assertSame(Company::STATUS_PENDING, $company->status_verifikasi);
        $this->assertNotNull($company->tos_disetujui_pada);
        $this->assertNotNull($company->tos_versi);
        $this->actingAs($account->fresh());

        $blocked = $this->post(route($publicationRoute.'.store'));
        if ($role === 'BUYER') {
            $blocked->assertRedirect(route('companies.edit'));
            $this->post(route('rfq.store'))->assertRedirect(route('companies.edit'));
            $this->post(route('po.store'))->assertRedirect(route('companies.edit'));
        } else {
            $blocked->assertForbidden();
        }
        $this->post(route('admin.companies.approve', $company))->assertForbidden();

        foreach (['NIB', 'IZIN_LINGKUNGAN', $document] as $type) {
            $this->post(route('companies.documents.store'), [
                'jenis' => $type,
                'dokumen' => UploadedFile::fake()->create($type.'.pdf', 100, 'application/pdf'),
                'berlaku_sampai' => now()->addYear()->toDateString(),
            ])->assertRedirect(route('companies.edit'))->assertSessionHasNoErrors();
        }

        $this->actingAs($admin)->post(route('admin.companies.reject', $company), [
            'alasan_penolakan' => 'Dokumen izin lingkungan perlu diperjelas.',
        ])->assertRedirect(route('admin.companies.index'));
        $this->assertSame(Company::STATUS_REJECTED, $company->fresh()->status_verifikasi);
        $this->actingAs($account->fresh())->get(route('companies.edit'))
            ->assertSee('Dokumen izin lingkungan perlu diperjelas.');

        $this->actingAs($admin)->post(route('admin.companies.approve', $company))
            ->assertRedirect(route('admin.companies.index'));
        $this->assertSame(Company::STATUS_VERIFIED, $company->fresh()->status_verifikasi);
        $this->assertSame(3, $company->documents()->where('status', 'VALID')->count());
        $this->actingAs($account->fresh())->get(route($publicationRoute.'.create'))->assertOk();
    }

    public function test_new_inspector_can_be_selected_and_registered_with_certificate(): void
    {
        Storage::fake(InspectorService::DISK);
        $admin = User::factory()->admin()->create();
        $account = $this->issue($admin, 'INSPECTOR');
        $category = Category::factory()->create(['status' => 'AKTIF', 'is_b3_prohibited' => false]);

        $this->get(route('admin.inspectors.create'))->assertOk()->assertSee($account->email);
        $this->post(route('admin.inspectors.store'), [
            'id_user' => $account->id_user,
            'bidang_keahlian' => [$category->id_categories],
            'wilayah_tugas' => 'Jawa Barat',
            'no_sertifikat' => 'INS-ONBOARD-001',
            'berlaku_sampai' => now()->addYear()->toDateString(),
            'sertifikat' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inspector_profiles', [
            'id_user' => $account->id_user, 'wilayah_tugas' => 'Jawa Barat', 'no_sertifikat' => 'INS-ONBOARD-001',
        ]);
    }

    public function test_mail_failure_keeps_account_and_resend_respects_cooldown_and_pending_status(): void
    {
        $fail = true;
        Event::listen(MessageSending::class, function () use (&$fail): void {
            if ($fail) {
                throw new TransportException('Transport sintetis gagal');
            }
        });

        $admin = User::factory()->admin()->create();
        $account = $this->issue($admin, 'BUYER', 'error');
        $this->assertNull($account->password_hash);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $account->email]);

        $fail = false;
        $resend = ['email_ulang' => $account->email];
        $this->post(route('admin.accounts.resend'), $resend)->assertSessionHas('error');
        $this->travel(61)->seconds();
        $this->post(route('admin.accounts.resend'), $resend)->assertSessionHas('success');
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());

        $account->update(['password_hash' => 'sandi-sudah-dibuat']);
        $this->travel(61)->seconds();
        $this->post(route('admin.accounts.resend'), $resend)->assertSessionHasErrors('email_ulang');
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_production_does_not_send_password_links_to_log_fallback(): void
    {
        $this->app->instance('env', 'production');
        config(['mail.default' => 'failover']);
        Notification::fake();

        $account = User::factory()->create(['role' => 'BUYER', 'password_hash' => null, 'status' => 'AKTIF']);
        $this->assertSame(PasswordLinkSender::DELIVERY_FAILED, app(PasswordLinkSender::class)->send($account->email));

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $account->email]);
        Notification::assertNothingSent();
    }

    private function issue(User $admin, string $role, string $flash = 'success'): User
    {
        $email = strtolower($role).'-onboarding@example.test';
        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'nama' => 'Mitra Uji '.$role,
            'email' => strtoupper($email),
            'role' => $role,
        ])->assertRedirect(route('admin.accounts.create'))->assertSessionHas($flash);

        return User::where('email', $email)->firstOrFail();
    }
}
