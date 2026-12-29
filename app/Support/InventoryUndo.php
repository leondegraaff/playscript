<?php

namespace App\Support;

use App\Models\InventoryItem;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Takes back the last thing somebody did with a label. It is kept in their
 * session, and it stops working as soon as anybody changed the same rows.
 */
class InventoryUndo
{
    private const KEY = 'inventory_undo';

    private const TABLES = ['inventory_uses', 'inventory_loans'];

    /** Does it, and remembers what was different before. */
    public static function around(InventoryItem $item, Closure $change): void
    {
        [$before, $after] = DB::transaction(function () use ($item, $change): array {
            $before = self::rows($item);
            $change();

            return [$before, self::rows($item)];
        });
        $changed = array_filter(
            array_keys($before + $after),
            fn (string $key) => ($before[$key] ?? null) != ($after[$key] ?? null),
        );
        session()->put(self::KEY, [
            'item' => $item->id,
            'before' => array_map(fn (string $key) => $before[$key] ?? null, array_combine($changed, $changed)),
            'after' => array_map(fn (string $key) => $after[$key] ?? null, array_combine($changed, $changed)),
        ]);
    }

    public static function isPossible(InventoryItem $item): bool
    {
        return session(self::KEY.'.item') === $item->id;
    }

    /** Whether it worked. */
    public static function run(InventoryItem $item): bool
    {
        if (! self::isPossible($item)) {
            return false;
        }

        /** @var array{before: array<string, array<string, mixed>|null>, after: array<string, array<string, mixed>|null>} $undo */
        $undo = session()->pull(self::KEY);

        return DB::transaction(function () use ($item, $undo): bool {
            InventoryItem::query()->whereKey($item->id)->lockForUpdate()->first();
            $now = self::rows($item);

            foreach ($undo['after'] as $key => $row) {
                if (($now[$key] ?? null) != $row) {
                    return false;
                }
            }

            foreach ($undo['before'] as $key => $row) {
                [$table, $id] = explode(':', $key);
                $query = DB::table($table)->where('id', (int) $id);

                match (true) {
                    $row === null => $query->delete(),
                    $undo['after'][$key] === null => DB::table($table)->insert($row),
                    default => $query->update($row),
                };
            }

            return true;
        });
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function rows(InventoryItem $item): array
    {
        $rows = ["inventory_items:{$item->id}" => (array) DB::table('inventory_items')->where('id', $item->id)->first(['broken_quantity', 'state_note'])];

        foreach (self::TABLES as $table) {
            foreach (DB::table($table)->where('inventory_item_id', $item->id)->get() as $row) {
                $rows["{$table}:{$row->id}"] = (array) $row;
            }
        }

        return $rows;
    }
}
