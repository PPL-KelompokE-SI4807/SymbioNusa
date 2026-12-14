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
        $user = $this->user();

        return $user !== null && $schedule !== null && $user->can('update', $schedule);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'frekuensi' => ['required', Rule::enum(SupplyFrequency::class)],
            'volume_per_periode_kg' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'decimal:0,2'],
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
            if ($validator->errors()->hasAny(['volume_per_periode_kg', 'mulai', 'selesai'])) {
                return;
            }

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
