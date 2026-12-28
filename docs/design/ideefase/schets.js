// Gedeeld door de twee schetsen: het kader, pictogrammen en menu's.
const icons = {
  more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
  camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
  reply: '<path d="M4 5h16v11H10l-4 4v-4H4z"/>',
  note: '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
  idea: '<path d="M5 4h14v11l-5 5H5z"/><path d="M14 20v-5h5"/>',
};
const icon = (name) => `<svg class="i" viewBox="0 0 24 24" aria-hidden="true">${icons[name]}</svg>`;
const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const $ = (q, el = document) => el.querySelector(q);

const theme = (dark) => (document.documentElement.dataset.theme = dark ? 'dark' : 'light');
theme(location.hash === '#donker');

function frame(current) {
  const items = ['Dashboard', 'Script', 'Personages', 'Planning', 'Afdelingen', 'Revisies', 'Printen', 'Mensen'];
  const link = (l) => `<a href="#" ${l === 'Script' ? 'aria-current="page"' : ''}>${l}</a>`;
  document.body.insertAdjacentHTML('afterbegin', `<aside>
    <p class="brand"><img src="../../../public/favicon.svg" alt=""><span>Play<b>Script</b></span></p>
    <div class="prod">Voorjaarsstuk 2027<small>Wissel van productie</small></div>
    <nav aria-label="Hoofdmenu">${items.map(link).join('')}</nav>
    <button class="btn" id="theme">Licht of donker</button></aside>`);
  document.body.insertAdjacentHTML('beforeend', `<nav class="bar" aria-label="Hoofdmenu">${['Start', 'Script', 'Rooster', 'Meer'].map(link).join('')}</nav>`);
  $('.tabs').innerHTML = [['Ideeën', 'ideeenbord.html'], ['Scèneplan', 'sceneplan.html'], ['Script', '#']]
    .map(([l, h]) => `<a href="${h}" ${l === current ? 'aria-current="page"' : ''}>${l}</a>`).join('');
  const carry = () => document.querySelectorAll('.tabs a[href*=".html"]').forEach((a) => (a.hash = document.documentElement.dataset.theme === 'dark' ? 'donker' : ''));
  $('#theme').onclick = () => { theme(document.documentElement.dataset.theme !== 'dark'); carry(); };
  carry();
}
document.addEventListener('click', (e) => {
  if (e.target.closest('a[href="#"]')) e.preventDefault();
  document.querySelectorAll('.menu[open]').forEach((m) => m.contains(e.target) || (m.open = false));
});
document.addEventListener('keydown', (e) => {
  const menu = e.key === 'Escape' && $('.menu[open]');
  if (menu) { menu.open = false; $('summary', menu).focus(); }
});
