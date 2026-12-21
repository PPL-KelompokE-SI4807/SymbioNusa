<?php

namespace App\Services\Dashboard;

/**
 * FND-04 (SYM-28): fasad data dasbor per peran, struktur FND v8 (docs/design/DESIGN.md, amandemen 19 Nov 2026).
 * Implementasi didelegasikan ke builder per peran agar tetap modular dan mudah dipelihara.
 */
class DashboardService
{
    /** Status order yang masih berjalan (bukan akhir). */
    public const ACTIVE_ORDER_STATUSES = [
        'MENUNGGU_KONFIRMASI', 'DIKONFIRMASI', 'INSPEKSI', 'LOLOS_INSPEKSI',
        'INVOICED', 'DIBAYAR', 'DALAM_PENGIRIMAN', 'DITERIMA', 'SENGKETA',
    ];

    /** Alur normal 10 langkah (03_STATUS_MAP) dalam tiga kelompok. */
    public const FLOW_GROUPS = [
        'Kesepakatan' => ['DRAFT', 'MENUNGGU_KONFIRMASI', 'DIKONFIRMASI'],
        'Mutu & pembayaran' => ['INSPEKSI', 'LOLOS_INSPEKSI', 'INVOICED', 'DIBAYAR'],
        'Pengiriman' => ['DALAM_PENGIRIMAN', 'DITERIMA', 'SELESAI'],
    ];

    /** Singkatan resmi label tahap untuk Sungai Order (panduan dashboard §7.1). */
    public const FLOW_SHORT_LABELS = [
        'MENUNGGU_KONFIRMASI' => 'Menunggu Konf.',
        'LOLOS_INSPEKSI' => 'Lolos Insp.',
        'INVOICED' => 'Menunggu Bayar',
        'DALAM_PENGIRIMAN' => 'Dalam Kirim',
    ];

    /** Jalur keluar dan tahap asalnya (panduan dashboard §6.1). */
    public const FLOW_EXITS = [
        'DITOLAK' => 'MENUNGGU_KONFIRMASI',
        'DIBATALKAN' => 'DIKONFIRMASI',
        'GAGAL_INSPEKSI' => 'INSPEKSI',
        'SENGKETA' => 'DITERIMA',
    ];

    /** Paling banyak baris yang dimuat per daftar; hitungan di judul tetap total sebenarnya. */
    public const LIST_LIMIT = 25;

    /** Lima kelas material dengan warna tetap (panduan dashboard §3.2). */
    public const MATERIAL_CLASSES = [
        'plastik' => 'Plastik',
        'pangan' => 'Pangan',
        'tekstil' => 'Tekstil',
        'kayu' => 'Kayu',
        'kertas' => 'Kertas',
    ];

    /**
     * Dasbor Admin (Senja di Sawah + varian Kaca).
     *
     * @return array<string, mixed>
     */
    public function admin(): array
    {
        $support = new DashboardSupport;
        $flowBuilder = new OrderFlowBuilder;

        return (new AdminDashboardBuilder($support, $flowBuilder))->build();
    }

    /**
     * Dasbor Seller (Senja di Sawah).
     *
     * @return array<string, mixed>
     */
    public function seller(int $companyId): array
    {
        $support = new DashboardSupport;
        $flowBuilder = new OrderFlowBuilder;
        $runningBuilder = new OrderRunningBuilder($support);

        return (new SellerDashboardBuilder($support, $flowBuilder, $runningBuilder))->build($companyId);
    }

    /**
     * Dasbor Buyer (Senja di Sawah).
     *
     * @return array<string, mixed>
     */
    public function buyer(int $companyId): array
    {
        $support = new DashboardSupport;
        $flowBuilder = new OrderFlowBuilder;
        $runningBuilder = new OrderRunningBuilder($support);

        return (new BuyerDashboardBuilder($support, $flowBuilder, $runningBuilder))->build($companyId);
    }

    /**
     * Dasbor Inspector (Senja di Sawah).
     *
     * @return array<string, mixed>
     */
    public function inspector(int $userId): array
    {
        return (new InspectorDashboardBuilder(new DashboardSupport))->build($userId);
    }

    /**
     * Token warna kategori (panduan dashboard §3.2) dari nama kategori.
     */
    public static function categoryColor(?string $name): ?string
    {
        return DashboardSupport::categoryColor($name);
    }
}
