<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Invoice::class) ?? false;
    }

    /** @return array<string, list<string|Closure>> */
    public function rules(): array
    {
        return [
            'purchase_orders_id_purchase_order' => [
                'bail',
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $po = PurchaseOrder::query()
                        ->where('companies_id_seller', $this->user()?->id_company)
                        ->find($this->integer($attribute));

                    if ($po === null) {
                        $fail('Purchase Order yang dipilih tidak tersedia.');
                    } elseif ($po->status !== OrderStatus::LOLOS_INSPEKSI) {
                        $fail('Purchase Order belum lolos inspeksi.');
                    } elseif ($po->invoice()->exists()) {
                        $fail('Invoice untuk Purchase Order ini sudah diterbitkan.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'purchase_orders_id_purchase_order.required' => 'Purchase Order wajib dipilih.',
            'purchase_orders_id_purchase_order.integer' => 'Purchase Order yang dipilih tidak valid.',
        ];
    }
}
