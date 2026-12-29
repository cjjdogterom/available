/* Gedrag voor alle pagina's, Nederlands en Engels. De meeste teksten staan in de pagina's zelf. */
/* ADRES: de testversie vervangt dit blok door haar eigen navigatie. */
const ONTVANGER = new URL('../inzending.php', document.currentScript.src);
const adres = {
  zoek: location.search,
  hier: location.pathname,
  zet(q) { history.replaceState(null, '', location.pathname + q); },
  anders(a, q) { a.search = q; return a.pathname; },
  mail(link) { location.href = link; },
  /* Stuurt een formulier naar het beheer en geeft het nummer terug. Lukt dat niet, dan volgt de e-mail. */
  async dien(gegevens) {
    const antwoord = await fetch(ONTVANGER, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(gegevens) });
    if (!antwoord.ok) throw new Error(antwoord.status);
    return (await antwoord.json()).nummer;
  },
};
/* EINDE ADRES */

const TEKSTEN = {
  nl: {
    sluit: 'Sluit', en: ' en ', bladzijde: (n, m) => `Bladzijde ${n} van ${m}`,
    onbekend: id => (id ? `ID ${id} staat niet in de lijst.` : 'Vul een ID in uit de lijst hierboven.'),
    niets: q => `Niets gevonden voor “${q}”. Probeer een ander woord, of combineer met OR.`,
    treffers: (n, q) => `${n} ${n === 1 ? 'resultaat' : 'resultaten'} voor “${q}”`,
    ontvangen: n => `Bedankt, uw gegevens zijn ontvangen. Uw nummer is ${n}.`,
    groet: ['Goedendag,', 'Met vriendelijke groet,'], gekopieerd: 'Gekopieerd', kopieerfout: 'Kopiëren lukt niet in deze browser',
  },
  en: {
    sluit: 'Close', en: ' and ', bladzijde: (n, m) => `Page ${n} of ${m}`,
    onbekend: id => (id ? `ID ${id} is not in the list.` : 'Enter an ID from the list above.'),
    niets: q => `Nothing found for “${q}”. Try another word, or combine words with OR.`,
    treffers: (n, q) => `${n} ${n === 1 ? 'result' : 'results'} for “${q}”`,
    ontvangen: n => `Thank you, we have received your details. Your number is ${n}.`,
    groet: ['Hello,', 'Kind regards,'], gekopieerd: 'Copied', kopieerfout: 'Copying does not work in this browser',
  },
};
const T = TEKSTEN[document.documentElement.lang] || TEKSTEN.nl;

const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const rustig = matchMedia('(prefers-reduced-motion: reduce)').matches;
const vraag = new URLSearchParams(adres.zoek);
/* Maakt een element met tekst of andere elementen erin. */
const maak = (soort, eigenschappen = {}, ...inhoud) => {
  const el = Object.assign(document.createElement(soort), eigenschappen);
  el.append(...inhoud);
  return el;
};

/* ---------- Menu op telefoon en tablet ---------- */
const menuknop = $('.menuknop');
const zetMenu = open => {
  menuknop.setAttribute('aria-expanded', open);
  menuknop.textContent = open ? T.sluit : 'Menu';
  $('#menu').classList.toggle('open', open);
};
const plaats = $('.plaats');
menuknop.addEventListener('click', () => zetMenu(menuknop.getAttribute('aria-expanded') !== 'true'));
menuknop.closest('header').addEventListener('keydown', e => {
  if (e.key !== 'Escape') return;
  if (plaats.open) { plaats.open = false; $('summary', plaats).focus(); }
  else if (menuknop.getAttribute('aria-expanded') === 'true') { zetMenu(false); menuknop.focus(); }
});
plaats.addEventListener('focusout', e => { if (e.relatedTarget && !plaats.contains(e.relatedTarget)) plaats.open = false; });
$('main').addEventListener('pointerdown', () => { plaats.open = false; });

/* ---------- Home: kies een module op het bord en zie wie of wat erbij past ---------- */
$$('[data-vinder]').forEach(vinder => {
  const { soorten, namen } = JSON.parse($('script', vinder).textContent);
  const uit = $('[data-uitslag]', vinder), tegels = $$('.tegel', vinder), knoppen = $$('[name=soort]', vinder);
  const passend = (soort, module) => soorten[soort].items.filter(d => d.modules.includes(module));
  let gekozen = 'FI';

  const teken = () => {
    const soort = knoppen.find(k => k.checked).value, d = soorten[soort], treffers = passend(soort, gekozen);
    tegels.forEach(tegel => {
      $('i', tegel).textContent = passend(soort, tegel.dataset.module).length;
      tegel.setAttribute('aria-pressed', tegel.dataset.module === gekozen);
    });
    const rijen = treffers.slice(0, 3).map(x => maak('li', {}, maak('a', { href: `${d.url}?id=${x.id}` }, maak('b', {}, x.titel), maak('span', {}, x.bij))));
    uit.replaceChildren(
      maak('h2', {}, `${d.zin} `, maak('b', {}, namen[gekozen])),
      treffers.length ? maak('ul', {}, ...rijen) : maak('p', {}, d.leeg),
      treffers.length ? maak('a', { className: 'knop', href: `${d.url}?module=${gekozen}` }, `${d.alle} (${treffers.length})`) : maak('a', { className: 'knop', href: d.doeurl }, d.doe),
    );
  };
  tegels.forEach(tegel => {
    tegel.setAttribute('role', 'button');
    const kies = e => { e.preventDefault(); e.stopPropagation(); gekozen = tegel.dataset.module; teken(); };
    tegel.addEventListener('click', e => { if (!e.metaKey && !e.ctrlKey && !e.shiftKey) kies(e); });
    tegel.addEventListener('keydown', e => { if (e.key === ' ') kies(e); });
  });
  knoppen.forEach(k => k.addEventListener('change', teken));
  teken();
});

/* ---------- Branchewiel: de naam en het aantal verschijnen in het midden ---------- */
$$('.wiel').forEach(wiel => {
  const naam = $('[data-wielnaam]', wiel), aantal = $('[data-wieltel]', wiel), rust = naam.textContent;
  const toon = punt => { naam.textContent = punt?.dataset.naam || rust; aantal.textContent = punt?.dataset.tel || ''; };
  wiel.addEventListener('pointerover', e => toon(e.target.closest('a')));
  wiel.addEventListener('pointerleave', () => toon());
});

/* ---------- Filters: een keuzelijst of een rij keuzerondjes, met hetzelfde handvat ---------- */
const filters = $$('[data-filter]').map(el => {
  const rondjes = $$('input', el);
  const opties = rondjes.length ? rondjes : [...el.options];
  const aan = rondjes.length ? 'checked' : 'selected';
  return {
    el,
    naam: el.dataset.filter,
    get waarde() { return opties.find(o => o[aan]).value; },
    get tekst() { const o = opties.find(x => x[aan]); return o.getAttribute('aria-label') || o.textContent; },
    zet(w) { (opties.find(o => o.value === w) || opties[0])[aan] = true; },
  };
});
const gekozenFilters = () => filters.filter(f => f.waarde).map(f => [f.naam, f.waarde]);

/* ---------- Lijsten: filteren, bladeren, details openen en opzoeken op ID ---------- */
$$('[data-lijst]').forEach(lijst => {
  const items = $$('tbody[data-id]', lijst);
  const per = +lijst.dataset.per;
  let blad = 1, bladen = 1;

  const over = () => items.filter(i => gekozenFilters().every(([naam, w]) => i.dataset[naam].split(' ').includes(w)));
  const zetOpen = (item, open) => {
    $('.detail', item).hidden = !open;
    item.classList.toggle('open', open);
    $('button', item).setAttribute('aria-expanded', open);
  };
  const teken = () => {
    const rest = over();
    bladen = Math.max(1, Math.ceil(rest.length / per));
    blad = Math.min(Math.max(1, blad), bladen);
    const zichtbaar = rest.slice((blad - 1) * per, blad * per);
    items.forEach(i => { i.hidden = !zichtbaar.includes(i); });
    const gekozen = filters.filter(f => f.waarde).map(f => f.tekst);
    $('.stand', lijst).textContent = `${rest.length} ${rest.length === 1 ? lijst.dataset.een : lijst.dataset.meer}${gekozen.length ? ` ${lijst.dataset.voor} ${gekozen.join(T.en)}` : ''}`;
    $('table', lijst).hidden = !rest.length;
    $('.leeg', lijst).hidden = !!rest.length;
    $('.bladeren', lijst).hidden = bladen === 1;
    $('[data-bladstand]', lijst).textContent = T.bladzijde(blad, bladen);
    $$('[data-blad]', lijst).forEach(b => { b.disabled = ['eerste', 'vorige'].includes(b.dataset.blad) ? blad === 1 : blad === bladen; });
  };
  const onthoud = () => {
    const q = new URLSearchParams(gekozenFilters());
    adres.zet(`${q}` && `?${q}`);
  };
  const wis = () => filters.forEach(f => f.zet(''));
  const toonId = id => {
    const item = items.find(i => i.dataset.id === id);
    if (!item) return false;
    if (!over().includes(item)) wis();
    blad = Math.floor(over().indexOf(item) / per) + 1;
    teken();
    zetOpen(item, true);
    item.scrollIntoView({ block: 'center', behavior: rustig ? 'auto' : 'smooth' });
    $('button', item).focus({ preventScroll: true });
    return true;
  };

  items.forEach(i => {
    zetOpen(i, false);
    $('.rij', i).addEventListener('click', () => { if (!`${getSelection()}`) zetOpen(i, $('.detail', i).hidden); });
  });
  filters.forEach(f => {
    f.zet(vraag.get(f.naam));
    f.el.addEventListener('change', () => { blad = 1; teken(); onthoud(); });
  });
  $('[data-wis]', lijst).addEventListener('click', () => { wis(); teken(); onthoud(); $('input, select', lijst).focus(); });
  $$('[data-blad]', lijst).forEach(b => b.addEventListener('click', () => {
    blad = { eerste: 1, vorige: blad - 1, volgende: blad + 1, laatste: bladen }[b.dataset.blad];
    teken();
    if (b.disabled) $('[data-blad]:not(:disabled)', lijst).focus();
  }));

  const opId = $('[data-op-id]', lijst), fout = $('.fout', opId), id = $('input', opId);
  const zetFout = tekst => { fout.textContent = tekst; fout.hidden = !tekst; id.toggleAttribute('aria-invalid', !!tekst); };
  opId.addEventListener('submit', e => { e.preventDefault(); zetFout(toonId(id.value.trim()) ? '' : T.onbekend(id.value.trim())); });
  opId.addEventListener('reset', () => zetFout(''));

  teken();
  if (vraag.has('id')) toonId(vraag.get('id'));
});

/* ---------- Zoeken op tekst, met AND, OR en NOT ---------- */
const zoeker = $('[data-zoeker]');
if (zoeker) {
  const bron = JSON.parse($('script', zoeker).textContent);
  const vorm = $('form', zoeker), veld = $('input', zoeker), stand = $('.stand', zoeker), uit = $('.treffers', zoeker);
  const heeft = (tekst, woord) => {
    const w = woord.toLowerCase().replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return new RegExp(`(^|[^\\p{L}\\p{N}])${w}${woord.length <= 3 ? '($|[^\\p{L}\\p{N}])' : ''}`, 'u').test(tekst);
  };
  const lees = q => {
    const groepen = [[]];
    let niet = false;
    (q.match(/"[^"]+"|[^\s"]+/g) || []).forEach(deel => {
      if (deel === 'OR') groepen.push([]);
      else if (deel === 'NOT') niet = true;
      else if (deel !== 'AND') { groepen.at(-1).push({ woord: deel.replaceAll('"', ''), niet }); niet = false; }
    });
    return groepen.filter(g => g.length);
  };
  const vind = () => {
    const q = veld.value.trim();
    const groepen = lees(q);
    adres.zet(q ? `?${new URLSearchParams({ zoek: q })}` : '');
    uit.replaceChildren();
    if (!groepen.length) { stand.textContent = ''; return; }
    const treffers = bron.filter(d => groepen.some(g => g.every(({ woord, niet }) => heeft(d.tekst, woord) !== niet)));
    stand.textContent = treffers.length ? T.treffers(treffers.length, q) : T.niets(q);
    uit.append(...treffers.map(d => maak('li', {}, maak('a', { href: d.url }, maak('b', {}, d.titel), maak('span', {}, `${d.soort} ${d.id}`), maak('i', {}, d.bij)))));
  };
  vorm.addEventListener('submit', e => { e.preventDefault(); vind(); });
  vorm.addEventListener('reset', () => setTimeout(() => { vind(); veld.focus(); }));
  if (vraag.has('zoek')) veld.value = vraag.get('zoek');
  setTimeout(vind);
}

/* ---------- Formulieren: de ingevulde velden gaan naar het beheer, of anders in een e-mail ---------- */
const form = $('#formulier');
if (form) {
  if (form.elements.id && vraag.has('id')) form.elements.id.value = vraag.get('id');
  const regels = $$('[data-regel]', form);
  const invoer = r => $('input, select, textarea', r);
  const waarde = r => (r.tagName === 'FIELDSET'
    ? $$('input:checked', r).map(i => i.nextElementSibling.textContent).join('; ')
    : invoer(r).value.trim());
  const naamvan = r => r.dataset.kop || $('label, legend', r).textContent;
  const tekst = () => [
    T.groet[0], '',
    ...regels.map(r => [naamvan(r), waarde(r)]).filter(([, w]) => w).map(([kop, w]) => `${kop}:${w.includes('\n') ? '\n' : ' '}${w}`),
    '', T.groet[1], (form.elements.naam || form.elements.contactpersoon).value.trim(),
  ].join('\n');
  const onderwerp = () => form.dataset.onderwerp.replace(/\{(\w+)\}/, (_, n) => form.elements[n].value.trim());
  const mailLink = () => `${$('[data-mail]', form).href}?subject=${encodeURIComponent(onderwerp())}&body=${encodeURIComponent(tekst().replace(/\n/g, '\r\n'))}`;

  const klaar = $('#klaar'), knop = $('[type=submit]', form), kopieer = $('#kopieer');
  const bericht = $('p', klaar), mailbericht = [...bericht.childNodes];
  const keuze = r => $$('input:checked', r).map(i => i.value);
  const gegevens = () => ({
    soort: form.dataset.soort, taal: document.documentElement.lang, leeglaten: form.elements.leeglaten.value,
    waarden: Object.fromEntries(regels.map(r => [invoer(r).name, { checkbox: keuze(r), radio: keuze(r)[0] || '' }[invoer(r).type] ?? waarde(r)])),
    regels: regels.map(r => [naamvan(r), waarde(r)]).filter(([, w]) => w),
  });
  const zetKlaar = nummer => {
    if (nummer === undefined) bericht.replaceChildren(...mailbericht); else bericht.textContent = T.ontvangen(nummer);
    kopieer.hidden = nummer !== undefined;
    klaar.hidden = false;
    klaar.focus();
  };

  const verplicht = regels.filter(r => r.matches('.moet'));
  const zetFout = (r, fout) => {
    $('.fout', r).hidden = !fout;
    if (fout) invoer(r).setAttribute('aria-invalid', 'true'); else invoer(r).removeAttribute('aria-invalid');
  };
  verplicht.forEach(r => r.addEventListener('input', () => zetFout(r, false)));
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const open = r => r.matches('.akkoord') && $('input:not(:checked)', r);  // hier moeten alle vinkjes aan
    const mis = verplicht.filter(r => !waarde(r) || open(r) || invoer(r).validity.typeMismatch);
    verplicht.forEach(r => zetFout(r, mis.includes(r)));
    if (mis.length) { (open(mis[0]) || invoer(mis[0])).focus(); mis[0].scrollIntoView({ block: 'center' }); return; }
    knop.disabled = true;
    try { zetKlaar(await adres.dien(gegevens())); }
    catch { knop.disabled = false; zetKlaar(); adres.mail(mailLink(), tekst()); }
  });
  form.addEventListener('reset', () => { verplicht.forEach(r => zetFout(r, false)); klaar.hidden = true; knop.disabled = false; });
  kopieer.addEventListener('click', async e => {
    const knop = e.currentTarget;
    knop.dataset.tekst ??= knop.textContent;
    try { await navigator.clipboard.writeText(tekst()); knop.textContent = T.gekopieerd; }
    catch { knop.textContent = T.kopieerfout; }
    setTimeout(() => { knop.textContent = knop.dataset.tekst; }, 2500);
  });
}

/* ---------- Taalwissel: filters en ingevulde velden gaan één keer mee naar dezelfde pagina in de andere taal ---------- */
const velden = $$('main form :is(input, textarea):not([name=leeglaten])');
$$('.taal').forEach(a => a.addEventListener('click', () => {
  const zoek = zoeker && $('#zoek').value.trim() ? [['zoek', $('#zoek').value.trim()]] : [];
  const q = new URLSearchParams([...gekozenFilters(), ...zoek]);
  const naar = adres.anders(a, `${q}` && `?${q}`);
  try { sessionStorage.setItem('taalwissel', JSON.stringify({ naar, waarden: velden.map(v => [v.value, v.checked]) })); }
  catch { /* zonder opslag begint de andere taal opnieuw */ }
}));
try {
  const mee = JSON.parse(sessionStorage.getItem('taalwissel'));
  sessionStorage.removeItem('taalwissel');
  if (form && mee?.naar === adres.hier) {
    velden.forEach((v, i) => { if (['checkbox', 'radio'].includes(v.type)) v.checked = mee.waarden[i][1]; else v.value = mee.waarden[i][0]; });
  }
} catch { /* niets om over te nemen */ }
$$('.meer').forEach(m => { m.open = $$('input, textarea', m).some(i => i.value); });
