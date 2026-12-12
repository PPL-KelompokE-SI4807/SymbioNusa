<?php

namespace App\Livewire;

use App\Http\Requests\ImpactFactorRules;
use App\Models\Category;
use App\Models\ImpactFactor;
use App\Services\Impact\ImpactCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ImpactFactorVersionForm extends Component
{
    /** @var array<string, mixed> */
    public array $parameters = [];

    /** @var array<string, mixed> */
    public array $sample = [
        'sample_weight' => '5000',
        'sample_distance' => '120',
        'sample_price' => '600',
    ];

    /** @var array<string, string>|null */
    #[Locked]
    public ?array $estimate = null;

    public function mount(): void
    {
        foreach (array_keys(ImpactFactorRules::parameters()) as $field) {
            $previousValue = old($field);
            $this->parameters[$field] = is_scalar($previousValue) ? (string) $previousValue : '';
        }
    }

    public function preview(ImpactCalculator $calculator): void
    {
        Gate::authorize('create', ImpactFactor::class);
        $this->estimate = null;
        $this->resetValidation();

        $parameters = ImpactFactorRules::parameters();
        $validated = Validator::make([...$this->parameters, ...$this->sample], $parameters + [
            'sample_weight' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'sample_distance' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'sample_price' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ], ImpactFactorRules::messages(), ImpactFactorRules::attributes() + [
            'sample_weight' => 'volume contoh',
            'sample_distance' => 'jarak pengiriman',
            'sample_price' => 'harga kesepakatan contoh',
        ])->validate();

        $this->estimate = $calculator->calculate(
            new ImpactFactor(array_intersect_key($validated, $parameters)),
            (string) $validated['sample_weight'],
            (string) $validated['sample_distance'],
            (string) $validated['sample_price'],
        );
    }

    public function render(): View
    {
        Gate::authorize('create', ImpactFactor::class);

        return view('livewire.impact-factor-version-form', [
            'categories' => Category::query()->active()->where('is_b3_prohibited', false)->orderBy('nama')->get(['id_categories', 'nama']),
        ]);
    }
}
