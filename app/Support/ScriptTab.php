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
    case Plan = 'plan.index';
    case Script = 'script';

    public function remember(Request $request, Production $production): void
    {
        $request->session()->put(self::key($production), $this->value);
    }

    /**
     * A production without scenes starts with planning them.
     */
    public static function last(Request $request, Production $production): self
    {
        return self::tryFrom((string) $request->session()->get(self::key($production)))
            ?? ($production->scenes()->exists() ? self::Script : self::Plan);
    }

    private static function key(Production $production): string
    {
        return "script_tab.{$production->id}";
    }
}
