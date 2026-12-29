<?php

namespace App\Support;

use App\Enums\LabelStyle;
use App\Models\Inventory;
use App\Models\LabelFormat;

/**
 * Where labels are on the paper, and how large things on them are. Everything
 * is in millimetres. On a roll every label is a page of its own.
 */
final readonly class LabelLayout
{
    /** A phone reads a smaller code only when it is lucky. */
    public const READABLE = 18.0;

    /** Fields of a sheet, with what they are on a roll. */
    public const SHEET = ['columns' => 1, 'rows' => 1, 'top' => 0, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0, 'shift_x' => 0, 'shift_y' => 0];

    private function __construct(
        public LabelStyle $style,
        public bool $isRoll,
        public float $width,
        public float $height,
        public float $pageWidth,
        public float $pageHeight,
        public int $columns,
        public int $rows,
        public float $top,
        public float $left,
        public float $gapX,
        public float $gapY,
        public float $shiftX,
        public float $shiftY,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function of(LabelStyle $style, array $data): self
    {
        $isRoll = (bool) ($data['is_roll'] ?? false);
        $data = [...self::SHEET, ...($isRoll ? array_diff_key($data, self::SHEET) : $data)];

        return new self(
            $style,
            $isRoll,
            (float) $data['width'],
            (float) $data['height'],
            (float) ($isRoll ? $data['width'] : $data['page_width']),
            (float) ($isRoll ? $data['height'] : $data['page_height']),
            (int) $data['columns'],
            (int) $data['rows'],
            (float) $data['top'],
            (float) $data['left'],
            (float) $data['gap_x'],
            (float) $data['gap_y'],
            (float) $data['shift_x'],
            (float) $data['shift_y'],
        );
    }

    /**
     * For whoever has set nothing: three sheets of plain A4 to cut.
     *
     * @return array<string, self>
     */
    public static function standard(): array
    {
        $a4 = ['page_width' => 210, 'page_height' => 297];

        return [
            'item' => self::of(LabelStyle::Item, [...$a4, 'width' => 90, 'height' => 44, 'columns' => 2, 'rows' => 6, 'top' => 9, 'left' => 12, 'gap_x' => 6, 'gap_y' => 3]),
            'tag' => self::of(LabelStyle::Tag, [...$a4, 'width' => 60, 'height' => 90, 'columns' => 3, 'rows' => 3, 'top' => 13.5, 'left' => 15]),
            'owner' => self::of(LabelStyle::Owner, [...$a4, 'width' => 186, 'height' => 137, 'columns' => 1, 'rows' => 2, 'top' => 9, 'left' => 12, 'gap_y' => 5]),
        ];
    }

    public static function find(Inventory $inventory, string $key): ?self
    {
        return self::standard()[$key] ?? $inventory->labelFormats()->find((int) $key)?->toLayout();
    }

    /**
     * To choose from.
     *
     * @return list<array<string, mixed>>
     */
    public static function options(Inventory $inventory): array
    {
        return [
            ...array_map(fn (string $key, self $layout) => ['key' => $key, 'name' => null, ...$layout->toArray()], array_keys(self::standard()), self::standard()),
            ...$inventory->labelFormats()->get()->map(fn (LabelFormat $format) => ['key' => (string) $format->id, 'name' => $format->name, ...$format->toLayout()->toArray()])->all(),
        ];
    }

    public function perPage(): int
    {
        return $this->columns * $this->rows;
    }

    /** The text is beside the code instead of above it. */
    public function isWide(): bool
    {
        return $this->style !== LabelStyle::Tag && $this->width >= 1.3 * $this->height;
    }

    public function padding(): float
    {
        return round(max(1.5, min(5.0, min($this->width, $this->height) * 0.07)), 1);
    }

    /** Room for the hole. */
    public function hole(): float
    {
        return $this->style === LabelStyle::Tag ? 8.0 : 0.0;
    }

    /** How large the code is, with the white around it. */
    public function codeSize(): float
    {
        $inner = ['width' => $this->width - 2 * $this->padding(), 'height' => $this->height - 2 * $this->padding() - $this->hole()];

        return round(max(0.0, match (true) {
            $this->style === LabelStyle::Owner => min($inner['width'] * 0.3, $inner['height'] * 0.4),
            $this->isWide() => min($inner['height'], $inner['width'] * 0.42),
            default => min($inner['width'], $inner['height'] * 0.55),
        }), 1);
    }

    /** How large the name is written: smaller when a long word would break. */
    public function nameSize(string $name = ''): float
    {
        $room = $this->isWide() ? $this->width - $this->codeSize() - 3 * $this->padding() : $this->width - 2 * $this->padding();

        return round(max(2.4, min(9.0, $this->height * 0.15, $room / 8, $room / (0.62 * max(1, ...array_map(mb_strlen(...), explode(' ', $name)))))), 1);
    }

    public function smallSize(): float
    {
        return round(max(2.0, $this->nameSize() * 0.62), 1);
    }

    /** The name of the group, on a label that says whose it is. */
    public function ownerSize(): float
    {
        return round(max(4.0, min(14.0, $this->width / 13, $this->height / 9)), 1);
    }

    /** How many small lines there is room for, under a name of two lines. */
    public function lines(): int
    {
        $height = $this->height - 2 * $this->padding() - $this->hole() - ($this->isWide() ? 0 : $this->codeSize() + $this->padding());

        return max(0, (int) floor(($height - 2.4 * $this->nameSize()) / (1.35 * $this->smallSize())));
    }

    /**
     * @return array{0: float, 1: float} from the left and the top of the page
     */
    public function position(int $index): array
    {
        return [
            round($this->left + $this->shiftX + ($index % $this->columns) * ($this->width + $this->gapX), 2),
            round($this->top + $this->shiftY + intdiv($index, $this->columns) * ($this->height + $this->gapY), 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'style' => $this->style->value,
            'is_roll' => $this->isRoll,
            'width' => $this->width,
            'height' => $this->height,
            'page_width' => $this->pageWidth,
            'page_height' => $this->pageHeight,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'top' => $this->top,
            'left' => $this->left,
            'gap_x' => $this->gapX,
            'gap_y' => $this->gapY,
            'shift_x' => $this->shiftX,
            'shift_y' => $this->shiftY,
            'code_size' => $this->codeSize(),
            'is_readable' => $this->codeSize() >= self::READABLE,
        ];
    }
}
