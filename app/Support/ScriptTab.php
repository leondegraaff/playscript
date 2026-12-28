<?php

namespace App\Support;

use App\Models\Production;
use Illuminate\Http\Request;

/**
 * The tabs of the script, for whoever writes. The menu opens the one that was
 * used last.
 */
enum ScriptTab: string
{
    case Ideas = 'ideas.index';
    case Plan = 'plan.index';
    case Script = 'script';

    public function remember(Request $request, Production $production): void
    {
        $request->session()->put(self::key($production), $this->value);
    }

    /**
     * Whoever comes here first gets the script, or what there is before it.
     */
    public static function last(Request $request, Production $production): self
    {
        return self::tryFrom((string) $request->session()->get(self::key($production))) ?? match (true) {
            $production->scenes()->exists() => self::Script,
            $production->planScenes()->exists() => self::Plan,
            default => self::Ideas,
        };
    }

    private static function key(Production $production): string
    {
        return "script_tab.{$production->id}";
    }
}
