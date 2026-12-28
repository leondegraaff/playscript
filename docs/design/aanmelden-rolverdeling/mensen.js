// Het kader van de schetsen in fase-5, met een ander menu-item en andere tabs.
function page(item, tabs, current) {
  frame('');
  document.querySelectorAll('aside nav a, .bar a').forEach((a) => a.toggleAttribute('aria-current', a.textContent === item));
  const hash = () => (document.documentElement.dataset.theme === 'dark' ? '#donker' : '');
  $('.tabs').innerHTML = tabs.map(([l, h]) => `<a href="${h === '#' ? h : h + hash()}" ${l === current ? 'aria-current="page"' : ''}>${l}</a>`).join('');
}
