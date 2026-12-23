<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-20')]
class NotificationInboxTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lonceng_membuka_notifikasi_milik_pengguna(): void
    {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $service = app(NotificationService::class);
        $service->send($owner->id_user, 'invoice.diterbitkan', ['pesan' => 'Tagihan untuk akun saya']);
        $service->send($other->id_user, 'invoice.diterbitkan', ['pesan' => 'Tagihan akun lain']);

        $this->actingAs($owner)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="Notifikasi, 1 belum dibaca"', false)
            ->assertSee('Tagihan untuk akun saya')
            ->assertDontSee('Tagihan akun lain');
    }

    public function test_hanya_pemilik_dapat_menandai_dan_waktu_baca_pertama_dipertahankan(): void
    {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $id = app(NotificationService::class)->send($owner->id_user, 'invoice.diterbitkan', []);
        $url = route('notifications.read', $id);
        $row = DB::table('notifications')->where('id_notification', $id);

        $this->actingAs($other)->post($url)->assertNotFound();
        $this->assertNull($row->value('read_at'));

        $this->actingAs($owner)->post($url)->assertRedirectToRoute('notifications.index', ['page' => 1]);
        $firstRead = $row->value('read_at');
        $this->assertNotNull($firstRead);
        $this->get(route('notifications.index'))->assertOk()->assertDontSee('1 belum dibaca');

        $this->travel(1)->minute();
        $this->post($url)->assertRedirect();
        $this->assertSame($firstRead, $row->value('read_at'));
    }

    public function test_tamu_diminta_masuk_sebelum_membuka_notifikasi(): void
    {
        $this->get(route('notifications.index'))->assertRedirectToRoute('login');
    }
}
