<?php

namespace App\Services\Inspector;

use App\Models\PurchaseOrder;
use App\Support\Format;
use Illuminate\Support\Str;

/**
 * Ekstraktor definisi parameter pemeriksaan dari `categories.spec_schema`,
 * nilai janji listing, dan label ambang batas toleransi PO (PBI-19 / SYM-23).
 */
class InspectionParameterSchema
{
    /**
     * @param  array<int, mixed>|null  $specSchema
     * @return list<array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }>
     */
    public function extractDefinitions(?array $specSchema, ?PurchaseOrder $po): array
    {
        $maxMoisture = $this->calculateMaxMoisture($po);
        $definitions = [];
        $hasMoistureParam = false;

        foreach ($specSchema ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $normalized = $this->normalizeSchemaItem($item, $maxMoisture);
            if ($normalized === null) {
                continue;
            }

            if ($normalized['key'] === 'kadar_air') {
                $hasMoistureParam = true;
            }
            $definitions[] = $normalized;
        }

        if (! $hasMoistureParam && $maxMoisture !== null) {
            $definitions[] = $this->defaultMoistureDefinition($maxMoisture);
        }

        if ($definitions === []) {
            $definitions[] = $this->fallbackSpecificationDefinition();
        }

        return $definitions;
    }

    /**
     * @param  array<string, mixed>  $promisedSpecs
     */
    public function resolvePromisedValue(array $promisedSpecs, string $nama, string $key): ?string
    {
        foreach ($promisedSpecs as $specKey => $specVal) {
            if (! is_scalar($specVal)) {
                continue;
            }
            if ($specKey === $nama || Str::slug((string) $specKey, '_') === $key) {
                $str = trim((string) $specVal);

                return $str !== '' ? $str : null;
            }
        }

        return null;
    }

    /**
     * @param  array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }  $def
     */
    public function formatThresholdLabel(array $def, ?string $promised): string
    {
        $unit = $def['satuan'] !== '' ? ' '.$def['satuan'] : '';

        if ($def['min'] !== null && $def['maks'] !== null) {
            return Format::number($def['min']).'–'.Format::number($def['maks']).$unit;
        }

        if ($def['maks'] !== null) {
            return 'Maks '.Format::number($def['maks']).$unit;
        }

        if ($def['min'] !== null) {
            return 'Min '.Format::number($def['min']).$unit;
        }

        if ($promised !== null) {
            return 'Target: '.$promised.$unit;
        }

        if ($def['pilihan'] !== []) {
            return implode(' / ', $def['pilihan']);
        }

        return $def['wajib'] ? 'Sesuai spesifikasi (wajib)' : 'Sesuai spesifikasi';
    }

    private function calculateMaxMoisture(?PurchaseOrder $po): ?float
    {
        if ($po?->kadar_air_maks_persen === null) {
            return null;
        }

        return round((float) $po->kadar_air_maks_persen + (float) ($po->toleransi_kadar_air_poin ?? 0), 2);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }|null
     */
    private function normalizeSchemaItem(array $item, ?float $maxMoisture): ?array
    {
        if (empty($item['nama'])) {
            return null;
        }

        $nama = trim((string) $item['nama']);
        $key = Str::slug($nama, '_');
        if ($key === '') {
            return null;
        }

        $min = isset($item['min']) && is_numeric($item['min']) ? (float) $item['min'] : null;
        $maks = isset($item['maks']) && is_numeric($item['maks']) ? (float) $item['maks'] : null;
        $tipe = isset($item['tipe']) && is_string($item['tipe']) ? $item['tipe'] : 'text';

        if ($this->isMoistureParameterKey($key)) {
            $key = 'kadar_air';
            $min ??= 0.0;
            $maks ??= $maxMoisture;

            if ($maks !== null) {
                // Evaluator hanya menerapkan ambang pada parameter numerik.
                $tipe = 'number';
            }
        }

        return [
            'key' => $key,
            'nama' => $nama,
            'tipe' => $tipe,
            'satuan' => isset($item['satuan']) && is_string($item['satuan']) ? $item['satuan'] : '',
            'wajib' => (bool) ($item['wajib'] ?? false),
            'pilihan' => isset($item['pilihan']) && is_array($item['pilihan'])
                ? array_values(array_map('strval', $item['pilihan']))
                : [],
            'min' => $min,
            'maks' => $maks,
        ];
    }

    private function isMoistureParameterKey(string $key): bool
    {
        return str_contains($key, 'kadar_air');
    }

    /**
     * @return array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }
     */
    private function defaultMoistureDefinition(float $maxMoisture): array
    {
        return [
            'key' => 'kadar_air',
            'nama' => 'Kadar Air',
            'tipe' => 'number',
            'satuan' => '%',
            'wajib' => true,
            'pilihan' => [],
            'min' => 0.0,
            'maks' => $maxMoisture,
        ];
    }

    /**
     * @return array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }
     */
    private function fallbackSpecificationDefinition(): array
    {
        return [
            'key' => 'kesesuaian_spesifikasi',
            'nama' => 'Kesesuaian Spesifikasi Material',
            'tipe' => 'text',
            'satuan' => '',
            'wajib' => true,
            'pilihan' => [],
            'min' => null,
            'maks' => null,
        ];
    }
}
