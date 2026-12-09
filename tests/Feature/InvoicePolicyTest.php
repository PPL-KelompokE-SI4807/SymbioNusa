<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoicePolicyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hanya_seller_pemilik_po_bisa_menerbitkan_dan_void_invoice(): void
    {
        $order = PurchaseOrder::factory()->invoiced()->create();
        $invoice = Invoice::factory()->for($order, 'purchaseOrder')->create();
        $seller = User::factory()->seller($order->seller)->create();
        $buyer = User::factory()->buyer($order->buyer)->create();
        $otherSeller = User::factory()->seller()->create();

        $this->assertTrue(Gate::forUser($seller)->allows('create', Invoice::class));
        $this->assertTrue(Gate::forUser($seller)->allows('create', [Invoice::class, $order]));
        $this->assertTrue(Gate::forUser($seller)->allows('void', $invoice));

        foreach ([$buyer, $otherSeller] as $user) {
            $this->assertFalse(Gate::forUser($user)->allows('create', [Invoice::class, $order]));
            $this->assertFalse(Gate::forUser($user)->allows('void', $invoice));
        }
    }

    public function test_hanya_pihak_po_bisa_melihat_dan_mengunduh_invoice(): void
    {
        $order = PurchaseOrder::factory()->invoiced()->create();
        $invoice = Invoice::factory()->for($order, 'purchaseOrder')->create();
        $seller = User::factory()->seller($order->seller)->create();
        $buyer = User::factory()->buyer($order->buyer)->create();

        foreach ([$seller, $buyer] as $user) {
            $this->assertTrue(Gate::forUser($user)->allows('viewAny', Invoice::class));
            $this->assertTrue(Gate::forUser($user)->allows('view', $invoice));
            $this->assertTrue(Gate::forUser($user)->allows('download', $invoice));
        }

        foreach ([User::factory()->buyer()->create(), User::factory()->admin()->create()] as $user) {
            $this->assertFalse(Gate::forUser($user)->allows('view', $invoice));
            $this->assertFalse(Gate::forUser($user)->allows('download', $invoice));
        }

        $invoice->status = InvoiceStatus::VOID->value;

        foreach ([$seller, $buyer] as $user) {
            $this->assertTrue(Gate::forUser($user)->allows('view', $invoice));
            $this->assertFalse(Gate::forUser($user)->allows('download', $invoice));
        }
    }
}
