<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The table 'Rechten' in docs/inventaris-specificatie.md. Whoever has no
 * access is not told that there is one.
 */
class InventoryPolicy
{
    /** Also adding and changing what is in it. */
    public function view(User $user, Inventory $inventory): Response
    {
        return $inventory->isOpenTo($user) ? Response::allow() : Response::denyAsNotFound();
    }

    /** The places, what goes out, and who else may. */
    public function manage(User $user, Inventory $inventory): Response
    {
        return match (true) {
            $inventory->isManagedBy($user) => Response::allow(),
            $inventory->isOpenTo($user) => Response::deny(),
            default => Response::denyAsNotFound(),
        };
    }
}
