<?php

namespace App\Models;

use App\Enums\MemberRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * What a group owns, above its productions. Who may see it follows from what
 * someone does in a production that uses it and is not over; only the managers
 * do not depend on that.
 *
 * @property int $id
 * @property string $name
 * @property string|null $owner_name on the labels, for everybody who finds one
 * @property string|null $owner_phone
 * @property string|null $owner_email
 * @property-read Collection<int, User> $managers
 */
#[Fillable(['name', 'owner_name', 'owner_phone', 'owner_email'])]
class Inventory extends Model
{
    /**
     * @return BelongsToMany<User, $this>
     */
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'inventory_managers')->orderBy('name');
    }

    /**
     * @return HasMany<Production, $this>
     */
    public function productions(): HasMany
    {
        return $this->hasMany(Production::class)->orderBy('name')->orderBy('id');
    }

    /**
     * @return HasMany<StoragePlace, $this>
     */
    public function places(): HasMany
    {
        return $this->hasMany(StoragePlace::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class)->orderBy('name')->orderBy('id');
    }

    /**
     * @return HasManyThrough<StorageSpot, StoragePlace, $this>
     */
    public function spots(): HasManyThrough
    {
        return $this->hasManyThrough(StorageSpot::class, StoragePlace::class);
    }

    /**
     * @return HasManyThrough<InventoryUse, InventoryItem, $this>
     */
    public function uses(): HasManyThrough
    {
        return $this->hasManyThrough(InventoryUse::class, InventoryItem::class);
    }

    /**
     * @return HasManyThrough<InventoryLoan, InventoryItem, $this>
     */
    public function loans(): HasManyThrough
    {
        return $this->hasManyThrough(InventoryLoan::class, InventoryItem::class);
    }

    /**
     * Sizes of labels that the group has at home.
     *
     * @return HasMany<LabelFormat, $this>
     */
    public function labelFormats(): HasMany
    {
        return $this->hasMany(LabelFormat::class)->orderBy('name')->orderBy('id');
    }

    /**
     * What is on a label. This is all that a stranger gets to read.
     *
     * @return array{name: string|null, phone: string|null, email: string|null}
     */
    public function owner(): array
    {
        return ['name' => $this->owner_name, 'phone' => $this->owner_phone, 'email' => $this->owner_email];
    }

    /**
     * @return HasManyThrough<InventoryPhoto, InventoryItem, $this>
     */
    public function photos(): HasManyThrough
    {
        return $this->hasManyThrough(InventoryPhoto::class, InventoryItem::class);
    }

    /**
     * Without a manager, because the account is gone, the directors are it.
     */
    public function isManagedBy(User $user): bool
    {
        $managers = $this->managers()->pluck('users.id');

        return $managers->isEmpty()
            ? ProductionMember::query()
                ->where('user_id', $user->id)
                ->whereRelation('production', 'inventory_id', $this->id)
                ->whereHas('roleAssignments', fn (Builder $roles) => $roles->whereIn('role', self::directors()))
                ->exists()
            : $managers->contains($user->id);
    }

    public function isOpenTo(User $user): bool
    {
        return self::for($user)->contains('id', $this->id);
    }

    /**
     * Every inventory that someone may look around in.
     *
     * @return Collection<int, Inventory>
     */
    public static function for(User $user): Collection
    {
        return self::query()->orderBy('name')->orderBy('id')->get()
            ->filter(fn (Inventory $inventory) => $inventory->isManagedBy($user) || $inventory->productions()
                ->whereNull('closed_at')
                ->whereHas('members', fn (Builder $members) => $members
                    ->where('user_id', $user->id)
                    ->whereHas('roleAssignments', fn (Builder $roles) => $roles->whereIn('role', self::directors())->orWhere('is_head', true)))
                ->exists())
            ->values();
    }

    /** Two who change it at once wait for each other. */
    public function lock(): void
    {
        self::query()->whereKey($this->id)->lockForUpdate()->first();
    }

    /**
     * @return list<string>
     */
    private static function directors(): array
    {
        return array_column(array_filter(MemberRole::cases(), fn (MemberRole $role) => $role->canPlan()), 'value');
    }
}
