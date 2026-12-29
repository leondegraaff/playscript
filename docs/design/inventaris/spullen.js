// Verzonnen spullen, gedeeld door alle schetsen van de inventaris. De tekeningen staan voor foto's.
const art = {
  koffer: ['#cdbfa6', '<path d="M75 58v-14h50v14" fill="none" stroke="#4d3320" stroke-width="7"/><rect x="38" y="56" width="124" height="74" rx="7" fill="#8a5a34"/><path d="M62 56v74M138 56v74" stroke="#6b4325" stroke-width="9"/><rect x="92" y="62" width="16" height="11" fill="#d9b65c"/>'],
  stoel: ['#c9cfc8', '<path d="M68 24v106M130 84v46M68 84h62" stroke="#5d3b22" stroke-width="9" fill="none"/><path d="M68 28h8v46h-8z" fill="#7c5231"/><rect x="62" y="76" width="74" height="13" rx="4" fill="#9c6a42"/><path d="M68 108h62" stroke="#5d3b22" stroke-width="5"/>'],
  lantaarn: ['#40434f', '<path d="M82 40a18 18 0 0 1 36 0" fill="none" stroke="#b7b3a8" stroke-width="5"/><path d="M78 42h44l6 14H72z" fill="#8f8b80"/><rect x="78" y="56" width="44" height="58" fill="#f5cf6b"/><path d="M100 72c10 12 8 26 0 28-8-2-10-16 0-28z" fill="#e8772e"/><path d="M78 56v58M100 56v10M122 56v58" stroke="#8f8b80" stroke-width="4"/><rect x="70" y="114" width="60" height="13" rx="3" fill="#8f8b80"/>'],
  telefoon: ['#d8c9b8', '<path d="M62 84h76l16 42H46z" fill="#25242b"/><circle cx="100" cy="104" r="17" fill="#d9d4c6"/><circle cx="100" cy="104" r="6" fill="#25242b"/><path d="M44 62c0-26 112-26 112 0v13h-30V62H74v13H44z" fill="#34333c"/>'],
  jas: ['#d5cfd9', '<path d="M82 24h36l30 18 12 58-18 5-10-34v66H68V71l-10 34-18-5 12-58z" fill="#2d3f66"/><path d="M82 24l18 26 18-26" fill="#eee7d8"/><path d="M100 50v86" stroke="#1c2a47" stroke-width="3"/><g fill="#d9b65c"><circle cx="92" cy="70" r="4"/><circle cx="108" cy="70" r="4"/><circle cx="92" cy="90" r="4"/><circle cx="108" cy="90" r="4"/></g>'],
  deur: ['#bfc6c9', '<rect x="60" y="12" width="80" height="126" fill="#5e7d6b"/><g fill="#4b6757"><rect x="70" y="22" width="26" height="44"/><rect x="104" y="22" width="26" height="44"/><rect x="70" y="78" width="26" height="50"/><rect x="104" y="78" width="26" height="50"/></g><circle cx="132" cy="76" r="4" fill="#e3c56f"/>'],
  theepot: ['#dccfc0', '<path d="M56 78c-22-2-24 34 8 34" fill="none" stroke="#b34a3c" stroke-width="8"/><path d="M140 86l28-20-10 40-22 10z" fill="#b34a3c"/><ellipse cx="100" cy="94" rx="46" ry="34" fill="#c75a4a"/><path d="M72 66h56l-8-12H80z" fill="#b34a3c"/><circle cx="100" cy="50" r="6" fill="#eee7d8"/>'],
  bank: ['#c6cdbf', '<rect x="26" y="46" width="148" height="13" rx="2" fill="#a5774b"/><rect x="26" y="64" width="148" height="11" rx="2" fill="#a5774b"/><rect x="20" y="86" width="160" height="13" rx="2" fill="#8d623b"/><path d="M42 46v86M158 46v86" stroke="#3f4346" stroke-width="8"/>'],
  spot: ['#3b3a44', '<path d="M100 10v28" stroke="#9a97a3" stroke-width="6"/><path d="M76 38h48l6 46H70z" fill="#18171c"/><ellipse cx="100" cy="86" rx="32" ry="10" fill="#fbe7a1"/><path d="M70 90l-32 52h124l-32-52z" fill="#fbe7a1" opacity=".28"/>'],
};
const photo = (key, label = '') => `<svg class="photo" viewBox="0 0 200 150" preserveAspectRatio="xMidYMid slice" ${label ? `role="img" aria-label="Foto van ${label}"` : 'aria-hidden="true"'}><rect width="200" height="150" fill="${art[key][0]}"/>${art[key][1]}</svg>`;

const NOW = 'Voorjaarsstuk 2027', OTHER = 'Jeugdstuk 2027';
const places = [
  { id: 'zolder', name: 'Kledingzolder', address: 'Dorpshuis, eerste verdieping', note: 'Smalle trap', contact: null, shelves: ['Rek A', 'Rek B', 'Hoedendozen'] },
  { id: 'berging', name: 'Berging', address: 'Dorpshuis, achter het podium', note: '', contact: null, shelves: ['Stelling 1', 'Stelling 2', 'Achterwand'] },
  { id: 'schuur', name: 'Schuur aan de dijk', address: 'Dijkweg 12', note: 'Aanhanger kan tot aan de deur', contact: { name: 'Henk', phone: '06 12 34 56 78', when: 'Liefst na zes uur bellen' }, shelves: ['Links', 'Rechts'] },
];
const items = [
  { id: 'koffer', name: 'Leren koffer', kind: 'Rekwisieten', count: 1, size: '62 × 42 × 20 cm', place: 'berging', shelf: 'Stelling 1', state: 'Goed', owner: 'Van de groep', words: ['reizen', 'bruin', 'jaren 40'], past: ['Zomerstuk 2025', 'De laatste trein, 2023'], used: null },
  { id: 'stoel', name: 'Houten stoel', kind: 'Decor', count: 12, size: '45 × 88 × 44 cm', place: 'berging', shelf: 'Achterwand', state: 'Goed', owner: 'Van de groep', words: ['café', 'keuken'], past: ['Zomerstuk 2025'], used: [NOW, 4] },
  { id: 'lantaarn', name: 'Stormlantaarn', kind: 'Rekwisieten', count: 2, size: '16 × 34 × 16 cm', place: 'berging', shelf: 'Stelling 1', state: 'Repareren', stateNote: 'Glas van één lantaarn is gebarsten', owner: 'Van de groep', words: ['licht', 'boot'], past: ['De laatste trein, 2023'], used: [NOW, 1] },
  { id: 'telefoon', name: 'Draaischijftelefoon', kind: 'Rekwisieten', count: 1, size: '24 × 14 × 20 cm', place: 'berging', shelf: 'Stelling 2', state: 'Goed', owner: 'Geleend van Ria', back: '1 juni 2027', words: ['zwart', 'jaren 50'], past: [], used: [OTHER, 1, '20 juni'] },
  { id: 'jas', name: 'Uniformjas', kind: 'Kleding', count: 1, size: 'Maat 52', place: 'zolder', shelf: 'Rek A', state: 'Goed', owner: 'Van de groep', words: ['blauw', 'kapitein'], past: ['Zomerstuk 2025'], used: [NOW, 1] },
  { id: 'deur', name: 'Deur in lijst', kind: 'Decor', count: 1, size: '95 × 210 × 30 cm', carry: 'Met twee mensen tillen', place: 'schuur', shelf: 'Rechts', state: 'Goed', owner: 'Van de groep', words: ['groen', 'draait naar links'], past: ['Zomerstuk 2025', 'De laatste trein, 2023'], used: null },
  { id: 'theepot', name: 'Theepot', kind: 'Rekwisieten', count: 1, size: '26 × 18 × 16 cm', place: 'berging', shelf: 'Stelling 2', state: 'Goed', owner: 'Van de groep', words: ['rood', 'keuken'], past: [], used: null },
  { id: 'bank', name: 'Wachtbank', kind: 'Decor', count: 1, size: '180 × 85 × 55 cm', carry: 'Met twee mensen tillen', place: 'schuur', shelf: 'Links', state: 'Goed', owner: 'Van de groep', words: ['steiger', 'park'], past: ['De laatste trein, 2023'], used: [NOW, 1] },
  { id: 'spot', name: 'Theaterspot', kind: 'Techniek', count: 6, size: '30 × 40 × 30 cm', place: 'schuur', shelf: 'Links', state: 'Goed', owner: 'Van de groep', words: ['licht'], past: ['Zomerstuk 2025'], used: [NOW, 4] },
];
const byId = (id) => items.find((i) => i.id === id);
const place = (id) => places.find((p) => p.id === id);
const free = (i) => i.count - (i.used?.[1] ?? 0);
const shelf = (i) => (/ [A-Z]$/.test(i.shelf) ? i.shelf.replace(/^R/, "r") : i.shelf.toLowerCase());
const amount = (i) => (i.count > 1 ? `${i.count} stuks` : '1 stuk');
const usePill = (i) => (!i.used ? '<span class="pill quiet">Vrij</span>' : i.used[0] === NOW ? `<span class="pill done">In gebruik${i.count > 1 ? ` · ${i.used[1]} van ${i.count}` : ''}</span>` : `<span class="pill no">${i.used[0]}</span>`);
const contactCard = (p) => (p.contact ? `<div class="contact"><p><b>${p.contact.name}</b><br><span class="muted">${p.contact.when}</span></p><a class="btn" href="#">Bel ${p.contact.phone}</a></div>` : '<p class="muted">Geen contact nodig</p>');

/** Het kader van de app, met Inventaris als eigen onderdeel. */
function inventoryPage(active) {
  page('Inventaris', [['Spullen', 'inventaris.html'], ['Plekken', 'plekken.html'], ['Labels', 'labels.html'], ['Scannen', 'scannen.html'], ['Uitgeleend', 'uitgeleend.html']], active);
  const nav = document.querySelector('aside nav');
  if (![...nav.children].some((a) => a.textContent === 'Inventaris')) {
    nav.insertAdjacentHTML('beforeend', '<a href="inventaris.html" aria-current="page">Inventaris</a>');
  }
}
