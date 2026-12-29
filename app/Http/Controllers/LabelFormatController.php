<?php

namespace App\Http\Controllers;

use App\Enums\LabelStyle;
use App\Enums\Language;
use App\Models\Inventory;
use App\Models\LabelFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The sizes of labels that a group has at home.
 */
class LabelFormatController extends Controller
{
    /** What the measures on a package are rounded to. */
    private const SLACK = 0.5;

    public function store(Request $request, Inventory $inventory): RedirectResponse
    {
        $inventory->labelFormats()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, Inventory $inventory, LabelFormat $labelFormat): RedirectResponse
    {
        $labelFormat->update($this->validated($request));

        return back();
    }

    public function destroy(Inventory $inventory, LabelFormat $labelFormat): RedirectResponse
    {
        $labelFormat->delete();

        return back();
    }

    /**
     * @return array{name: string, style: string, layout: array<string, mixed>}
     */
    private function validated(Request $request): array
    {
        $isRoll = $request->boolean('is_roll');
        $isOwner = $request->input('style') === LabelStyle::Owner->value;
        // Written as '63,5' as well as '63.5'.
        $request->merge(array_map(
            fn (mixed $value) => is_string($value) ? str_replace(',', '.', trim($value)) : $value,
            $request->only('width', 'height', 'page_width', 'page_height', 'top', 'left', 'gap_x', 'gap_y', 'shift_x', 'shift_y'),
        ));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'style' => ['required', Rule::enum(LabelStyle::class)],
            'is_roll' => ['boolean'],
            'width' => ['required', 'numeric', $isOwner ? 'min:80' : 'min:15', 'max:500'],
            'height' => ['required', 'numeric', $isOwner ? 'min:50' : 'min:10', 'max:500'],
            ...($isRoll ? [] : [
                'page_width' => ['required', 'numeric', 'between:50,500'],
                'page_height' => ['required', 'numeric', 'between:50,500'],
                'columns' => ['required', 'integer', 'between:1,20'],
                'rows' => ['required', 'integer', 'between:1,50'],
                'top' => ['required', 'numeric', 'between:0,200'],
                'left' => ['required', 'numeric', 'between:0,200'],
                'gap_x' => ['required', 'numeric', 'between:0,100'],
                'gap_y' => ['required', 'numeric', 'between:0,100'],
                'shift_x' => ['required', 'numeric', 'between:-20,20'],
                'shift_y' => ['required', 'numeric', 'between:-20,20'],
            ]),
        ]);
        $layout = array_map(floatval(...), array_diff_key($data, ['name' => 0, 'style' => 0, 'is_roll' => 0]));

        if (! $isRoll) {
            foreach ([['width', 'columns', 'left', 'gap_x', 'page_width'], ['height', 'rows', 'top', 'gap_y', 'page_height']] as [$size, $count, $margin, $gap, $page]) {
                $used = $layout[$margin] + $layout[$count] * $layout[$size] + ($layout[$count] - 1) * $layout[$gap];

                if ($used > $layout[$page] + self::SLACK) {
                    throw ValidationException::withMessages([$count => __('messages.label_too_large', ['size' => Language::current()->number(round($used, 1))])]);
                }
            }
        }

        return ['name' => $data['name'], 'style' => $data['style'], 'layout' => [...$layout, 'is_roll' => $isRoll]];
    }
}
