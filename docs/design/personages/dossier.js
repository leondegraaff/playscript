// Verzonnen verhaal, hetzelfde als op het ideeënbord en het scèneplan.
icons.lock = '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>';
icons.pen = '<path d="M4 20l1-4L16 5l3 3L8 19z"/>';
const cast = {
  hanna: { name: 'Hanna', short: 'Schipper van het laatste veer', lead: 1, wide: [23, 30], small: [26, 28] },
  ilse: { name: 'Ilse', short: 'Dochter van Hanna, wil weg', lead: 1, wide: [55, 19], small: [72, 24] },
  bram: { name: 'Bram', short: 'Knecht aan boord', lead: 1, wide: [46, 53], small: [48, 50] },
  douwe: { name: 'Douwe', short: 'Broer van Hanna, elf jaar weg', lead: 1, wide: [14, 82], small: [16, 76] },
  vera: { name: 'Vera', short: 'Beste vriendin van Ilse', lead: 1, wide: [71, 77], small: [82, 72] },
  reiziger: { name: 'Reiziger', short: 'Vaart elke dag mee', wide: [86, 20], small: [88, 7] },
  knipper: { name: 'Kaartjesknipper', short: 'Kent de regels', wide: [88, 53], small: [40, 6] },
};
const kinds = { family: 'Familie', love: 'Liefde', friend: 'Vriendschap', work: 'Werk', clash: 'Ruzie' };
// Van, met, begin en einde van het stuk. Een geheim ziet alleen wie schrijft of regisseert.
const ties = [
  { a: 'hanna', b: 'ilse', from: ['family', 'Praten langs elkaar heen'], to: ['family', 'Laten elkaar gaan'] },
  { a: 'hanna', b: 'douwe', from: ['clash', 'Elf jaar geen contact'], to: ['family', 'Weer broer en zus'] },
  { a: 'hanna', b: 'bram', from: ['work', 'Schipper en knecht'], to: ['friend', 'Als een zoon'] },
  { a: 'ilse', b: 'bram', from: ['friend', 'Varen al jaren samen'], to: ['love', 'Getrouwd'] },
  { a: 'ilse', b: 'vera', from: ['friend', 'Beste vriendinnen'], to: ['friend', 'Beste vriendinnen'] },
  { a: 'vera', b: 'bram', from: ['clash', 'Vertrouwt hem niet'], to: ['friend', 'Geeft hem een kans'] },
  { a: 'douwe', b: 'vera', from: ['work', 'Bouwen samen de brug'], to: ['work', 'Hun geheim ligt op straat'], secret: 1 },
  { a: 'ilse', b: 'reiziger', from: ['family', 'Is haar vader'], to: ['family', 'Is haar vader'], secret: 1 },
  { a: 'reiziger', b: 'knipper', from: ['clash', 'Vaart zwart mee'], to: ['friend', 'Knijpt een oogje dicht'] },
];
const five = ['hanna', 'ilse', 'bram', 'douwe', 'vera'];
const scenes = [
  ['De eerste overtocht', [...five, 'reiziger']], ['Mist', five], ['De kaartjesknipper', ['ilse', 'bram', 'douwe', 'knipper']], ['Hoogwater', ['hanna', 'douwe']],
  ['Aan de overkant', five], ['De bruiloft', ['hanna', 'ilse', 'bram', 'vera']], ['Motorpech', ['hanna', 'bram', 'douwe']], ['Het laatste veer', [...five, 'reiziger']],
];
const together = (a, b) => scenes.filter(([, who]) => who.includes(a) && who.includes(b)).length;
const other = (t, id) => (t.a === id ? t.b : t.a);
const face = (id) => `<span class="face ${cast[id].lead ? 'lead' : ''}" aria-hidden="true">${cast[id].name[0]}</span>`;
const lock = `<span class="pill lock">${icon('lock')}Alleen schrijvers en regie</span>`;

// Elke soort heeft een eigen kleur en een eigen vorm.
function line(kind, x1, y1, x2, y2, width = 0) {
  const dx = x2 - x1, dy = y2 - y1, n = Math.hypot(dx, dy) || 1, ux = dx / n, uy = dy / n, at = (d, off) => `${(x1 + ux * d - uy * off).toFixed(1)} ${(y1 + uy * d + ux * off).toFixed(1)}`;
  if (width) return `<path d="M${at(0, 0)}L${at(n, 0)}" class="share" style="stroke-width:${width}"/>`;
  if (kind === 'family') return [-3, 3].map((o) => `<path class="k-family" d="M${at(0, o)}L${at(n, o)}"/>`).join('');
  if (kind === 'clash') { let d = `M${at(0, 0)}`; for (let i = 8, s = 1; i < n - 4; i += 8, s = -s) d += `L${at(i, 5 * s)}`; return `<path class="k-clash" d="${d}L${at(n, 0)}"/>`; }
  if (kind === 'love') { let d = `M${at(0, 0)}`; const steps = Math.max(2, Math.round(n / 26)); for (let i = 0, s = 1; i < steps; i++, s = -s) d += `Q${at((i + 0.5) * n / steps, 9 * s)} ${at((i + 1) * n / steps, 0)}`; return `<path class="k-love" d="${d}"/>`; }
  return `<path class="k-${kind}" d="M${at(0, 0)}L${at(n, 0)}"/>`;
}
const sample = (kind) => `<svg class="sample" viewBox="0 0 34 14" aria-hidden="true">${line(kind, 1, 7, 33, 7)}</svg>`;

// Het web: knoppen voor de mensen, lijnen eronder, woorden op de lijn.
function web(el, state) {
  const w = el.clientWidth, h = el.clientHeight, small = w < 560, pos = (id) => { const [x, y] = state.moved?.[id] ?? state.place?.[id] ?? cast[id][small ? 'small' : 'wide']; return [x * w / 100, y * h / 100]; };
  const ids = state.only ?? Object.keys(cast), shown = [];
  if (state.view === 'stage') ids.forEach((a, i) => ids.slice(i + 1).forEach((b) => { const n = together(a, b); if (n) shown.push({ a, b, n }); }));
  else ties.filter((t) => ids.includes(t.a) && ids.includes(t.b) && !(t.secret && state.player)).forEach((t) => { const [kind, text] = t[state.end ? 'to' : 'from']; if (!state.off?.has(kind)) shown.push({ ...t, kind, text }); });
  const near = (t) => !state.pick || t.a === state.pick || t.b === state.pick;
  const linked = new Set(state.pick ? [state.pick, ...shown.filter(near).flatMap((t) => [t.a, t.b])] : ids);
  let svg = '', html = '';
  shown.forEach((t) => {
    const [x1, y1] = pos(t.a), [x2, y2] = pos(t.b), dim = near(t) ? '' : 'dim';
    svg += `<g class="${dim} ${t.secret ? 'secret' : ''}">${line(t.kind, x1, y1, x2, y2, t.n ? 1 + t.n * 1.7 : 0)}</g>`;
    if (dim || small || state.quiet) return;
    if (t.n && !state.pick) return;
    html += `<span class="tie" style="left:${(x1 + x2) / 2}px;top:${(y1 + y2) / 2}px">${t.secret ? icon('lock') : ''}${t.n ? `${t.n} ${t.n === 1 ? 'scène' : 'scènes'}` : t.text}</span>`;
  });
  ids.forEach((id) => { const [x, y] = pos(id); html += `<button class="node ${linked.has(id) ? '' : 'dim'}" data-node="${id}" aria-pressed="${state.pick === id}" style="left:${x}px;top:${y}px">${face(id)}<b>${cast[id].name}</b></button>`; });
  const focus = document.activeElement?.dataset?.node;
  el.innerHTML = `<svg width="${w}" height="${h}" aria-hidden="true">${svg}</svg>${html}`;
  if (focus) $(`[data-node="${focus}"]`, el)?.focus();
}
const tabs = [['Dossiers', 'dossiers.html'], ['Relaties', 'relaties.html'], ['Bezetting', '#'], ['Rolverdeling', '#']];
