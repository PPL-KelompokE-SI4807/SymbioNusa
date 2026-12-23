<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\InteractsWithCategoryPayload;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    use InteractsWithCategoryPayload;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $category = $this->route('category');

        if ($category instanceof Category) {
            return $this->user()?->can('update', $category) ?? false;
        }

        return $this->user()?->can('create', Category::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $categoryId = $category instanceof Category ? $category->id_categories : (int) $category;

        return $this->categoryRules([
            function (string $attribute, mixed $value, \Closure $fail) use ($categoryId) {
                if ((int) $value === (int) $categoryId) {
                    $fail('Kategori tidak boleh menjadi induk untuk dirinya sendiri.');
                }
            },
        ]);
    }
}
