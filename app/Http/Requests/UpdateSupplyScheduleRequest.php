<?php

namespace App\Http\Requests;

use App\Enums\SupplyFrequency;
use App\Http\Requests\Concerns\ValidatesSupplySchedule;
use App\Models\SupplySchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSupplyScheduleRequest extends FormRequest
{
    use ValidatesSupplySchedule;

    public function authorize(): bool
    {
        /** @var SupplySchedule|null $schedule */
        $schedule = $this->route('schedule');

        if (! $schedule) {
            return false;
        }

        $user = $this->user();

        return $user !== null
            && $user->activeRole() === 'SELLER'
            && $user->company !== null
            && $user->company->isVerified()
            && (int) $user->id_company === (int) $schedule->listing?->companies_id_company;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'frekuensi' => ['required', Rule::enum(SupplyFrequency::class)],
            'volume_per_periode_kg' => ['required', 'numeric', 'min:0.01'],
            'mulai' => ['required', 'date'],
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
            /** @var SupplySchedule|null $schedule */
            $schedule = $this->route('schedule');
            if (! $schedule) {
                return;
            }

            if (! $schedule->isActive()) {
                $validator->errors()->add(
                    'frekuensi',
                    'Jadwal pasokan yang sudah dihentikan tidak dapat diubah.'
                );

                return;
            }

            $this->validateScheduleAgainstListing(
                $validator,
                $schedule->listing,
                $schedule->id_supply_schedule
            );
        });
    }
}
