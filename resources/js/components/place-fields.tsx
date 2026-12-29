import { useState } from 'react';
import Field from '@/components/field';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { PlaceOption } from '@/types';

/** A place, and then a spot in it. */
export default function PlaceFields({
    places,
    place,
    spot,
    errors,
    required = false,
}: {
    places: PlaceOption[];
    place?: number | null;
    spot?: number | null;
    errors: Record<string, string | undefined>;
    required?: boolean;
}) {
    const [placeId, setPlaceId] = useState(place ? String(place) : '');
    const spots = places.find(({ id }) => String(id) === placeId)?.spots ?? [];

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <Field
                name="storage_place_id"
                label={t('inventory.place')}
                error={errors.storage_place_id}
            >
                <Select
                    id="storage_place_id"
                    name="storage_place_id"
                    required={required}
                    value={placeId}
                    onChange={({ target }) => setPlaceId(target.value)}
                >
                    <option value="">{t('inventory.no_place')}</option>
                    {places.map(({ id, name }) => (
                        <option key={id} value={id}>
                            {name}
                        </option>
                    ))}
                </Select>
            </Field>
            {spots.length > 0 && (
                <Field
                    name="storage_spot_id"
                    label={t('inventory.spot')}
                    error={errors.storage_spot_id}
                >
                    <Select
                        key={placeId}
                        id="storage_spot_id"
                        name="storage_spot_id"
                        defaultValue={spot ?? ''}
                    >
                        <option value="">{t('inventory.no_spot')}</option>
                        {spots.map(({ id, name }) => (
                            <option key={id} value={id}>
                                {name}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
        </div>
    );
}
