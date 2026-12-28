import { readFileSync } from 'node:fs';
import { expect, test } from 'vite-plus/test';

const css = readFileSync('docs/design/tokens.css', 'utf8');

function tokens(selector: string): Record<string, string> {
    const start = css.indexOf(`${selector} {`);
    const block = css.slice(start, css.indexOf('\n}', start));

    return Object.fromEntries(
        [
            ...block.matchAll(
                /--(?:color|(?=mark-))([a-z-]+?): ?(#[0-9A-F]{6})/gi,
            ),
        ].map(([, name, value]) => [name.replace(/^-/, ''), value]),
    );
}

function luminance(hex: string): number {
    const [r, g, b] = [1, 3, 5].map((index) => {
        const channel = parseInt(hex.slice(index, index + 2), 16) / 255;

        return channel <= 0.04045
            ? channel / 12.92
            : ((channel + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrast(a: string, b: string): number {
    const [light, dark] = [luminance(a), luminance(b)].sort((x, y) => y - x);

    return (light + 0.05) / (dark + 0.05);
}

const pairs = [
    ['ink', 'ground'],
    ['ink', 'surface'],
    ['ink', 'soft'],
    ['ink', 'tint'],
    ['ink', 'selection'],
    ['muted', 'ground'],
    ['muted', 'surface'],
    ['ink', 'paper'],
    ['muted', 'paper'],
    ['muted', 'tint'],
    ['on-slate', 'slate'],
    ['on-green', 'green'],
    ['on-slate', 'negative'],
    ['green-text', 'tint'],
    ['negative-fg', 'negative-bg'],
    ['negative-fg', 'surface'],
    ['mark-direction', 'paper'],
    ['mark-entrance', 'paper'],
    ['mark-set', 'paper'],
    ['mark-light', 'paper'],
    ['mark-sound', 'paper'],
    ['mark-music', 'paper'],
    ['ink', 'mark-prop-bg'],
    ['ink', 'mark-question-bg'],
];

test.each([
    ['light', ':root'],
    ['dark', '[data-theme="dark"]'],
])('text has a contrast of at least 4.5 in %s', (_, selector) => {
    const colors = tokens(selector);

    for (const [text, background] of pairs) {
        expect(
            contrast(colors[text], colors[background]),
            `${text} on ${background}`,
        ).toBeGreaterThanOrEqual(4.5);
    }
});
