<?php

namespace App\Services\Dashboard;

/** Data demonstrasi peta wilayah dasbor Admin Kaca. */
final class AdminKacaRegionFixtures
{
    private const WEST_JAVA = 'Jawa Barat';

    private const CENTRAL_JAVA = 'Jawa Tengah';

    private const EAST_JAVA = 'Jawa Timur';

    public const REGIONS = [
        [
            'code' => 'SRG', 'name' => 'Serang', 'prov' => 'Banten',
            'c' => 0, 'r' => 1, 'orders' => 2, 'ton' => 6.1, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'TGR', 'name' => 'Tangerang', 'prov' => 'Banten',
            'c' => 1, 'r' => 1, 'orders' => 5, 'ton' => 14.8, 'inspectors' => 2, 'status' => 'temuan',
            'note' => 'Label kemasan cacahan plastik tidak mencantumkan kode resin', 'noteId' => 'CMP-0031',
        ],
        [
            'code' => 'JKT', 'name' => 'Jakarta Timur', 'prov' => 'DKI Jakarta',
            'c' => 2, 'r' => 0, 'orders' => 6, 'ton' => 12.2, 'inspectors' => 2, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'BKS', 'name' => 'Bekasi', 'prov' => self::WEST_JAVA,
            'c' => 3, 'r' => 0, 'orders' => 7, 'ton' => 21.4, 'inspectors' => 2, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'KRW', 'name' => 'Karawang', 'prov' => self::WEST_JAVA,
            'c' => 4, 'r' => 0, 'orders' => 4, 'ton' => 15.9, 'inspectors' => 1, 'status' => 'peringatan',
            'note' => 'Dua pengiriman tanpa manifes digital dalam 30 hari', 'noteId' => 'CMP-0028',
        ],
        [
            'code' => 'BGR', 'name' => 'Bogor', 'prov' => self::WEST_JAVA,
            'c' => 2, 'r' => 1, 'orders' => 3, 'ton' => 7.3, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'CMH', 'name' => 'Cimahi', 'prov' => self::WEST_JAVA,
            'c' => 3, 'r' => 1, 'orders' => 4, 'ton' => 9.8, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'BDG', 'name' => 'Bandung', 'prov' => self::WEST_JAVA,
            'c' => 4, 'r' => 1, 'orders' => 9, 'ton' => 33.8, 'inspectors' => 3, 'status' => 'temuan',
            'note' => 'Kadar air ampas tahu di atas batas pada 2 inspeksi', 'noteId' => 'CMP-0033',
        ],
        [
            'code' => 'MJL', 'name' => 'Majalaya', 'prov' => self::WEST_JAVA,
            'c' => 4, 'r' => 2, 'orders' => 3, 'ton' => 8.4, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'TSM', 'name' => 'Tasikmalaya', 'prov' => self::WEST_JAVA,
            'c' => 5, 'r' => 2, 'orders' => 0, 'ton' => 0.0, 'inspectors' => 0, 'status' => 'sepi',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'CRB', 'name' => 'Cirebon', 'prov' => self::WEST_JAVA,
            'c' => 6, 'r' => 1, 'orders' => 1, 'ton' => 2.6, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'TGL', 'name' => 'Tegal', 'prov' => self::CENTRAL_JAVA,
            'c' => 7, 'r' => 1, 'orders' => 0, 'ton' => 0.0, 'inspectors' => 0, 'status' => 'sepi',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SMG', 'name' => 'Semarang', 'prov' => self::CENTRAL_JAVA,
            'c' => 8, 'r' => 0, 'orders' => 4, 'ton' => 11.7, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'KDS', 'name' => 'Kudus', 'prov' => self::CENTRAL_JAVA,
            'c' => 9, 'r' => 0, 'orders' => 2, 'ton' => 5.2, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SKA', 'name' => 'Surakarta', 'prov' => self::CENTRAL_JAVA,
            'c' => 8, 'r' => 1, 'orders' => 1, 'ton' => 1.9, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'GSK', 'name' => 'Gresik', 'prov' => self::EAST_JAVA,
            'c' => 10, 'r' => 0, 'orders' => 0, 'ton' => 0.0, 'inspectors' => 0, 'status' => 'sepi',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SBY', 'name' => 'Surabaya', 'prov' => self::EAST_JAVA,
            'c' => 11, 'r' => 0, 'orders' => 3, 'ton' => 8.9, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SDA', 'name' => 'Sidoarjo', 'prov' => self::EAST_JAVA,
            'c' => 11, 'r' => 1, 'orders' => 2, 'ton' => 4.4, 'inspectors' => 0, 'status' => 'temuan',
            'note' => 'Laporan mutu serbuk kayu belum diunggah lewat 7 hari', 'noteId' => 'CMP-0035',
        ],
        [
            'code' => 'MLG', 'name' => 'Malang', 'prov' => self::EAST_JAVA,
            'c' => 10, 'r' => 2, 'orders' => 1, 'ton' => 2.2, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
    ];
}
