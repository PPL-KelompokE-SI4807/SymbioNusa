<?php

namespace App\Http\Requests;

use App\Models\Watchlist;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class WatchlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        $watchlist = $this->route('watchlist');

        return $watchlist instanceof Watchlist
            ? Gate::allows('update', $watchlist)
            : Gate::allows('create', Watchlist::class);
    }

    public function rules(): array
    {
        $watchlist = $this->route('watchlist');
        $keepCategories = $watchlist instanceof Watchlist && count($watchlist->categoryIds()) > 1
            && $this->input('kriteria.kategori') === 'keep';

        return [
            'kriteria' => ['nullable', 'array:kategori,wilayah,volume_min,volume_max,harga_min,harga_max'],
            'kriteria.kategori' => $keepCategories ? ['in:keep'] : ['nullable', 'integer', 'exists:categories,id_categories'],
            'kriteria.wilayah' => ['nullable', 'string', 'max:150'],
            'kriteria.volume_min' => ['nullable', 'numeric', 'min:0'],
            'kriteria.volume_max' => ['nullable', 'numeric', 'min:0', ...($this->filled('kriteria.volume_min') ? ['gte:kriteria.volume_min'] : [])],
            'kriteria.harga_min' => ['nullable', 'numeric', 'min:0'],
            'kriteria.harga_max' => ['nullable', 'numeric', 'min:0', ...($this->filled('kriteria.harga_min') ? ['gte:kriteria.harga_min'] : [])],
            'aktif' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kriteria.array' => 'Kriteria pantauan tidak valid.',
            'kriteria.kategori.integer' => 'Pilih kategori material yang tersedia.',
            'kriteria.kategori.exists' => 'Pilih kategori material yang tersedia.',
            'kriteria.wilayah.string' => 'Wilayah harus berupa teks.',
            'kriteria.wilayah.max' => 'Wilayah maksimal 150 karakter.',
            'kriteria.*.numeric' => 'Masukkan nilai berupa angka.',
            'kriteria.*.min' => 'Nilai harus nol atau lebih besar.',
            'kriteria.*.gte' => 'Batas maksimum harus sama dengan atau lebih besar dari batas minimum.',
            'aktif.required' => 'Tentukan status pantauan.',
            'aktif.boolean' => 'Status pantauan tidak valid.',
        ];
    }
}
