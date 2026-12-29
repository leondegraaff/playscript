<?php

namespace App\Http\Requests\Productions;

use App\Enums\Language;
use App\Models\Inventory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'language' => ['sometimes', 'required', Rule::enum(Language::class)],
            // Only one that this user knows of already.
            'inventory_id' => ['nullable', 'integer', Rule::in($this->inventories()->modelKeys())],
        ];
    }

    /** With one there is nothing to choose, with more it is on the form. */
    public function inventoryId(): ?int
    {
        $known = $this->inventories();

        return $known->count() === 1 ? $known->first()?->id : ($this->integer('inventory_id') ?: null);
    }

    /**
     * @return Collection<int, Inventory>
     */
    private function inventories(): Collection
    {
        return Inventory::for($this->user());
    }
}
