import { t } from '@/lib/i18n';
import type { LabelMeasures } from '@/types';

/** A sheet as it lies in the printer. With onStart the first label is chosen on it. */
export default function LabelSheet({
    layout,
    start = 1,
    onStart,
}: {
    layout: LabelMeasures;
    start?: number;
    onStart?: (start: number) => void;
}) {
    const {
        page_width: width,
        page_height: height,
        columns,
        rows,
        is_roll: isRoll,
    } = layout;
    const all = Array.from(
        { length: Math.min(columns * rows, 1000) },
        (_, index) => index,
    );
    const at = (index: number) => ({
        left: `${((layout.left + layout.shift_x + (index % columns) * (layout.width + layout.gap_x)) / width) * 100}%`,
        top: `${((layout.top + layout.shift_y + Math.floor(index / columns) * (layout.height + layout.gap_y)) / height) * 100}%`,
        width: `${(layout.width / width) * 100}%`,
        height: `${(layout.height / height) * 100}%`,
    });
    const box = 'absolute rounded-sm border';

    return (
        <div
            role={onStart ? 'group' : 'img'}
            aria-label={onStart ? t('label.start') : t('label.preview')}
            className="relative w-full max-w-60 overflow-hidden border bg-print-paper"
            style={{ aspectRatio: `${width} / ${height}` }}
        >
            {isRoll
                ? null
                : all.map((index) =>
                      onStart ? (
                          <button
                              key={index}
                              type="button"
                              aria-pressed={index + 1 === start}
                              aria-label={t('label.start_at', {
                                  number: index + 1,
                              })}
                              onClick={() => onStart(index + 1)}
                              className={`${box} ${index + 1 < start ? 'border-dashed opacity-40' : 'bg-slate'}`}
                              style={at(index)}
                          />
                      ) : (
                          <span
                              key={index}
                              className={`${box} bg-soft`}
                              style={at(index)}
                          />
                      ),
                  )}
        </div>
    );
}
