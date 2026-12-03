<?php

namespace App\Http\Requests;

use App\Models\GoodsReceipt;
use App\Models\ShipmentManifest;
use App\Services\GoodsReceipt\ToleranceEvaluator;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi input penerimaan barang (PBI-12 / SYM-16) mengikuti DDL `goods_receipts`.
 */
class GoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'berat_diterima_kg' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'berat_ditolak_kg' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'kadar_air_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'kondisi' => ['required', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->route('goodsReceipt') === null) {
            $rules['shipments_manifests_id_shipment_manifest'] = [
                'required',
                'integer',
                'exists:shipments_manifests,id_shipment_manifest',
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'shipments_manifests_id_shipment_manifest.required' => 'Pilih pengiriman yang akan dicatat penerimaannya.',
            'shipments_manifests_id_shipment_manifest.exists' => 'Pengiriman yang dipilih tidak ditemukan.',
            'berat_diterima_kg.required' => 'Berat diterima wajib diisi.',
            'berat_diterima_kg.numeric' => 'Berat diterima harus berupa angka.',
            'berat_diterima_kg.min' => 'Berat diterima tidak boleh negatif.',
            'berat_ditolak_kg.numeric' => 'Berat ditolak harus berupa angka.',
            'berat_ditolak_kg.min' => 'Berat ditolak tidak boleh negatif.',
            'kadar_air_persen.numeric' => 'Kadar air harus berupa angka.',
            'kadar_air_persen.min' => 'Kadar air minimal 0%.',
            'kadar_air_persen.max' => 'Kadar air maksimal 100%.',
            'kondisi.required' => 'Kondisi material wajib dipilih atau diisi.',
            'kondisi.max' => 'Kondisi material maksimal 255 karakter.',
            'catatan.max' => 'Catatan penerimaan maksimal 255 karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $shipment = $this->resolveShipment();
            if (! $shipment) {
                return;
            }

            $order = $shipment->purchaseOrder;
            $accepted = round((float) $this->input('berat_diterima_kg', 0), 2);
            $rejected = round((float) ($this->input('berat_ditolak_kg') ?? 0), 2);

            if ($accepted + $rejected <= 0) {
                $validator->errors()->add('berat_diterima_kg', 'Total berat diterima dan ditolak harus lebih dari 0 kg.');

                return;
            }

            $evaluator = app(ToleranceEvaluator::class);
            $maxTotal = $evaluator->maxTotalWeightKg($shipment, $order);
            if (round($accepted + $rejected, 2) > $maxTotal) {
                $validator->errors()->add(
                    'berat_diterima_kg',
                    'Jumlah berat diterima dan ditolak ('.Format::kg($accepted + $rejected).') tidak boleh melebihi batas berat dikirim ditambah toleransi ('.Format::kg($maxTotal).').'
                );
            }

            if ($order->kadar_air_maks_persen !== null && ($this->input('kadar_air_persen') === null || $this->input('kadar_air_persen') === '')) {
                $validator->errors()->add('kadar_air_persen', 'Kadar air terukur wajib diisi karena kategori material ini mensyaratkannya.');
            }
        });
    }

    private function resolveShipment(): ?ShipmentManifest
    {
        $receipt = $this->route('goodsReceipt');
        if ($receipt instanceof GoodsReceipt) {
            return $receipt->shipmentManifest()->with('purchaseOrder')->first();
        }

        $shipmentId = (int) $this->input('shipments_manifests_id_shipment_manifest');
        if ($shipmentId <= 0) {
            return null;
        }

        return ShipmentManifest::query()->with('purchaseOrder')->find($shipmentId);
    }
}
