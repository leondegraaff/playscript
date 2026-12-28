/** Two texts cut in three: the same start, what differs, the same end. */
export function difference(
    was: string,
    now: string,
): [start: string, was: string, now: string, end: string] {
    // By word, so that half a word never stands out.
    const [a, b] = [was, now].map((text) => text.split(/(?<=\s)/));
    const max = Math.min(a.length, b.length);
    let start = 0;

    while (start < max && a[start] === b[start]) {
        start++;
    }

    let end = 0;

    while (end < max - start && a.at(-1 - end) === b.at(-1 - end)) {
        end++;
    }

    const middle = (words: string[]) =>
        words.slice(start, words.length - end).join('');

    return [
        a.slice(0, start).join(''),
        middle(a),
        middle(b),
        a.slice(a.length - end).join(''),
    ];
}
