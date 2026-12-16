<?php

namespace App\Http\Requests;

use App\Enums\SupplyFrequency;
use App\Http\Requests\Concerns\ValidatesSupplySchedule;
use App\Models\Listing;
use App\Models\SupplySchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSupplyScheduleRequest extends FormRequest
{
    use ValidatesSupplySchedule;

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->can('create', SupplySchedule::class)) {
            return false;
        }

        $listingId = $this->input('listings_id_listings');
        if (is_numeric($listingId) && $this->listingBelongsToOtherCompany((int) $listingId)) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'listings_id_listings' => ['required', 'integer', 'exists:listings,id_listings'],
            'frekuensi' => ['required', Rule::enum(SupplyFrequency::class)],
            'volume_per_periode_kg' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'decimal:0,2'],
            'mulai' => ['required', 'date', 'after_or_equal:today'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->scheduleMessages();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['listings_id_listings', 'volume_per_periode_kg', 'mulai', 'selesai'])) {
                return;
            }

            /** @var Listing|null $listing */
            $listing = Listing::find($this->input('listings_id_listings'));
            $this->validateScheduleAgainstListing($validator, $listing);
        });
    }
}
