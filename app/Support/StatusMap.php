<?php

namespace App\Support;

/**
 * Label UI dan varian badge per nilai ENUM DDL, salinan dari docs/design/prompts/03_STATUS_MAP.md.
 *
 * Dipakai sampai tiap modul punya PHP Enum sendiri (AGENTS.md §5.7). Enum milik modul boleh
 * memanggil kelas ini dari method label()/badge() supaya label tetap satu sumber.
 */
final class StatusMap
{
    /** @var array<string, array<int|string, array{0: string, 1: string}>> */
    private const MAP = [
        'purchase_orders.status' => [
            'DRAFT' => ['Draf', 'warning'],
            'MENUNGGU_KONFIRMASI' => ['Menunggu Konfirmasi', 'warning'],
            'DIKONFIRMASI' => ['Dikonfirmasi', 'success'],
            'INSPEKSI' => ['Inspeksi', 'info'],
            'LOLOS_INSPEKSI' => ['Lolos Inspeksi', 'success'],
            'GAGAL_INSPEKSI' => ['Gagal Inspeksi', 'danger'],
            'INVOICED' => ['Menunggu Pembayaran', 'warning'],
            'DIBAYAR' => ['Dibayar', 'success'],
            'DALAM_PENGIRIMAN' => ['Dalam Pengiriman', 'info'],
            'DITERIMA' => ['Diterima', 'info'],
            'SELESAI' => ['Selesai', 'success'],
            'SENGKETA' => ['Sengketa', 'danger'],
            'DIBATALKAN' => ['Dibatalkan', 'neutral'],
            'DITOLAK' => ['Ditolak', 'danger'],
        ],
        'rfq_contracts.status' => [
            'TERBUKA' => ['Terbuka', 'warning'],
            'NEGOSIASI' => ['Negosiasi', 'info'],
            'DISEPAKATI' => ['Disepakati', 'success'],
            'DITOLAK' => ['Ditolak', 'danger'],
            'KEDALUWARSA' => ['Kedaluwarsa', 'neutral'],
            'DITARIK' => ['Ditarik', 'neutral'],
        ],
        'companies.status_verifikasi' => [
            'PENDING' => ['Menunggu Verifikasi', 'warning'],
            'TERVERIFIKASI' => ['Terverifikasi', 'success'],
            'DITOLAK' => ['Ditolak', 'danger'],
        ],
        'listings.status' => [
            'DRAF' => ['Draf', 'warning'],
            'PUBLISHED' => ['Dipublikasikan', 'success'],
            'DIARSIPKAN' => ['Diarsipkan', 'neutral'],
        ],
        'supply_schedules.status' => [
            'AKTIF' => ['Aktif', 'success'],
            'DIHENTIKAN' => ['Dihentikan', 'neutral'],
        ],
        'supply_schedules.frekuensi' => [
            'MINGGUAN' => ['Mingguan', 'info'],
            'BULANAN' => ['Bulanan', 'info'],
        ],
        'demand_requests.status' => [
            'DRAF' => ['Draf', 'warning'],
            'TERBUKA' => ['Terbuka', 'warning'],
            'TERPENUHI' => ['Terpenuhi', 'success'],
            'KEDALUWARSA' => ['Kedaluwarsa', 'neutral'],
        ],
        'demand_requests.frekuensi' => [
            'SEKALI' => ['Sekali', 'neutral'],
            'MINGGUAN' => ['Mingguan', 'info'],
            'BULANAN' => ['Bulanan', 'info'],
        ],
        'shipments_manifests.status' => [
            'DRAF' => ['Draf', 'warning'],
            'DALAM_PERJALANAN' => ['Dalam Perjalanan', 'info'],
            'TIBA' => ['Tiba', 'success'],
            'DIBATALKAN' => ['Dibatalkan', 'neutral'],
        ],
        'goods_receipts.status_toleransi' => [
            'DALAM' => ['Dalam toleransi', 'success'],
            'DI_LUAR' => ['Di luar toleransi', 'danger'],
        ],
        'goods_receipts.status_penyesuaian' => [
            'TIDAK_ADA' => ['Tanpa penyesuaian', 'neutral'],
            'MENUNGGU' => ['Menunggu Penyesuaian', 'warning'],
            'SELESAI' => ['Penyesuaian Selesai', 'success'],
        ],
        'invoices.status' => [
            'TERBIT' => ['Menunggu Pembayaran', 'warning'],
            'DIBAYAR' => ['Dibayar', 'success'],
            'VOID' => ['Void', 'neutral'],
        ],
        'payments.status_verifikasi' => [
            'MENUNGGU' => ['Menunggu Verifikasi', 'warning'],
            'VALID' => ['Terverifikasi', 'success'],
            'DITOLAK' => ['Ditolak', 'danger'],
        ],
        'disputes.status' => [
            'DIBUKA' => ['Dibuka', 'danger'],
            'DIPROSES' => ['Diproses', 'info'],
            'SELESAI' => ['Selesai', 'success'],
            'DITARIK' => ['Ditarik', 'neutral'],
        ],
        'disputes.jenis' => [
            'SELISIH_TONASE' => ['Selisih tonase', 'neutral'],
            'KADAR_AIR' => ['Kadar air', 'neutral'],
            'MUTU' => ['Mutu', 'neutral'],
            'LAINNYA' => ['Lainnya', 'neutral'],
        ],
        'inspections.status' => [
            'DITUGASKAN' => ['Ditugaskan', 'warning'],
            'DIPROSES' => ['Diproses', 'info'],
            'SELESAI' => ['Selesai', 'success'],
            'DIBATALKAN' => ['Dibatalkan', 'neutral'],
        ],
        'inspections.mode_verifikasi' => [
            'DESK' => ['Desk', 'neutral'],
            'LAPANGAN' => ['Lapangan', 'neutral'],
        ],
        'inspection_results.status' => [
            'DRAF' => ['Draf', 'warning'],
            'FINAL' => ['Final', 'success'],
        ],
        'inspection_results.hasil' => [
            'LULUS' => ['Lolos', 'success'],
            'GAGAL' => ['Tidak lolos', 'danger'],
            'SEBAGIAN_LOLOS' => ['Sebagian lolos', 'warning'],
            '' => ['Belum diisi', 'warning'],
        ],
        'inspection_results.sumber_bukti' => [
            'FOTO' => ['Foto', 'neutral'],
            'LAB' => ['Lab', 'neutral'],
            'LAPANGAN' => ['Lapangan', 'neutral'],
        ],
        'document_verifications.status' => [
            'MENUNGGU' => ['Menunggu Verifikasi', 'warning'],
            'SETUJU' => ['Disetujui', 'success'],
            'DITOLAK' => ['Ditolak', 'danger'],
            'DIBATALKAN' => ['Dibatalkan', 'neutral'],
        ],
        'categories.status' => [
            'AKTIF' => ['Aktif', 'success'],
            'ARSIP' => ['Diarsipkan', 'neutral'],
        ],
        'categories.tingkat_risiko' => [
            'RENDAH' => ['Risiko Rendah', 'neutral'],
            'TINGGI' => ['Risiko Tinggi', 'warning'],
        ],
        'impact_factors.aktif' => [
            '1' => ['Aktif', 'success'],
            '0' => ['Nonaktif', 'neutral'],
        ],
        // Status turunan (bukan ENUM DDL), lihat App\Enums\InspectorStatus.
        'inspector_profiles.status' => [
            'AKTIF' => ['Aktif', 'success'],
            'SEGERA_BERAKHIR' => ['Segera Berakhir', 'warning'],
            'NONAKTIF' => ['Nonaktif', 'neutral'],
        ],
        'compliance_notes.status_tindak_lanjut' => [
            'TEMUAN' => ['Temuan', 'danger'],
            'PERINGATAN' => ['Peringatan', 'danger'],
            'DITINDAKLANJUTI' => ['Ditindaklanjuti', 'info'],
            'SELESAI' => ['Selesai', 'success'],
        ],
        'compliance_notes.jenis' => [
            'TEMUAN' => ['Temuan', 'neutral'],
            'PERINGATAN' => ['Peringatan', 'warning'],
        ],
    ];

    public static function label(string $field, string|\BackedEnum|null $value): string
    {
        $val = $value instanceof \BackedEnum ? (string) $value->value : $value;

        return self::MAP[$field][$val ?? ''][0] ?? ($val ?? '–');
    }

    public static function badge(string $field, string|\BackedEnum|null $value): string
    {
        $val = $value instanceof \BackedEnum ? (string) $value->value : $value;

        return self::MAP[$field][$val ?? ''][1] ?? 'neutral';
    }
}
