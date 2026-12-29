/* Beheer van de SAP Expert Base. Alles wat bezoekers invullen komt als gewone tekst op het scherm, nooit als HTML. */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
/* maak('p', { className: 'x' }, 'tekst', element): lege delen worden overgeslagen. */
const maak = (soort, { op = {}, attr = {}, ...eigenschappen } = {}, ...inhoud) => {
  const el = Object.assign(document.createElement(soort), eigenschappen);
  Object.entries(op).forEach(([wat, doe]) => el.addEventListener(wat, doe));
  Object.entries(attr).forEach(([naam, waarde]) => el.setAttribute(naam, waarde));
  el.append(...inhoud.flat().filter(Boolean));
  return el;
};
const knop = (tekst, doe, className = '') => maak('button', { type: 'button', className, op: { click: doe } }, tekst);

const SOORT = { vraag: 'Vraag', aanbod: 'Aanbod', bedrijf: 'Bedrijf', reactie: 'Reactie op vraag', interesse: 'Interesse' };
const STATUS = { nieuw: 'Nieuw', behandeling: 'In behandeling', klaar: 'Afgehandeld', archief: 'Archief' };
const LIJSTPAGINA = { vraag: 'vraag', aanbod: 'aanbod', bedrijf: 'bedrijven' };
const MAANDEN = 'januari februari maart april mei juni juli augustus september oktober november december'.split(' ');
const CONTACT = { naam: 'Naam', bedrijf: 'Bedrijf', email: 'E-mail', telefoon: 'Telefoon', telefoon2: 'Telefoon 2', adres: 'Adres', postcode: 'Postcode', plaats: 'Plaats', homepage: 'Homepage' };
/* Velden voor de site: [naam, label, vorm, uitleg]. De server kent dezelfde velden, zie VELDEN in kern/omzetten.php. */
const MAANDUITLEG = 'Bijvoorbeeld maart 2027, of direct. Leeg betekent in overleg.';
const VELDEN = {
  vraag: [['titel', 'Titel', 'tweetalig'], ['tekst', 'Omschrijving', 'tweetalig-lang'], ['modules', 'Modules', 'meer'], ['branches', 'Branches', 'meer'], ['vorm', 'Dienstverband', 'meer'],
    ['plaats', 'Locatie', 'tekst'], ['inzet', 'Inzet', 'keuze'], ['van', 'Van', 'maand', MAANDUITLEG], ['tot', 'Tot en met', 'maand', 'Leeg betekent zonder einddatum.']],
  aanbod: [['titel', 'Titel (one-liner)', 'tweetalig'], ['modules', 'Modules', 'meer'], ['branches', 'Branches', 'meer'], ['vorm', 'Dienstverband', 'meer'], ['van', 'Beschikbaar', 'maand', MAANDUITLEG],
    ['inzet', 'Inzet', 'keuze'], ['ervaring', 'Ervaring', 'keuze'], ['cert', 'Gecertificeerd', 'tekst'], ['projecten', 'Projecten, één per regel', 'regels'], ['opleiding', 'Opleiding', 'tekst']],
  bedrijf: [['titel', 'Naam op de site', 'tweetalig'], ['tekst', 'Omschrijving', 'tweetalig-lang'], ['branches', 'Branches', 'meer'], ['modules', 'Modules', 'meer'], ['plaats', 'Plaats', 'tekst'],
    ['web', 'Homepage op de site', 'tekst', 'Alleen invullen bij een vermelding met link.'], ['aantal', 'Aantal consultants', 'keuze'], ['partner', 'Partner van SAP', 'keuze'], ['aanbevolen', 'Bij de aanbevolen bedrijven tonen', 'janee']],
};
const BEELDEN = [
  ['nieuw', 'Nieuw', r => r.status === 'nieuw'],
  ['behandeling', 'In behandeling', r => r.status === 'behandeling' && r.bron !== 'voorbeeld'],
  ['site', 'Op de site', r => r.openbaar],
  ['klaar', 'Afgehandeld', r => r.status === 'klaar'],
  ['archief', 'Archief', r => r.status === 'archief'],
  ['alles', 'Alles', () => true],
];
const LEEG = {
  nieuw: 'Er is niets nieuws. Zodra iemand een formulier op de site invult, staat het hier.', behandeling: 'Er is niets in behandeling.', site: 'Er staat niets op de site.',
  klaar: 'Er is nog niets afgehandeld.', archief: 'Het archief is leeg.', alles: 'Er zijn nog geen inzendingen.',
};

const scherm = $('#scherm'), dialoog = $('#dialoog'), melding = $('#melding');
let alles = [], keuzes = {}, onveilig = false, beeld = 'nieuw', soort = '', zoek = '', open = null, gewijzigd = false;

/* ---------- Hulp ---------- */
const datum = (iso, metTijd) => {
  if (!iso) return 'Datum onbekend';
  const d = new Date(iso);
  return `${d.getDate()} ${MAANDEN[d.getMonth()]} ${d.getFullYear()}${metTijd ? `, ${iso.slice(11, 16)}` : ''}`;
};
const maandtekst = jm => (/^\d{4}-\d\d$/.test(jm) ? `${MAANDEN[+jm.slice(5) - 1]} ${jm.slice(0, 4)}` : jm);
const titel = r => r.publiek.titel?.[0] || r.contact.bedrijf || r.contact.naam || 'Nog zonder titel';
const van = r => [...new Set([r.contact.naam, r.contact.bedrijf])].filter(Boolean).join(', ');
const vind = id => alles.find(r => r.id === id);
const code = m => ({ S4: 'S/4' }[m] || m);
const codes = lijst => maak('span', { className: 'codes' }, lijst.map(m => maak('abbr', { className: `g-${keuzes.modules.find(k => k[0] === m)[2]}`, title: keuzes.modules.find(k => k[0] === m)[1] }, code(m))));

let meldingTijd;
const meld = (tekst, fout = false) => {
  clearTimeout(meldingTijd);
  melding.textContent = tekst;
  melding.className = fout ? 'fout zichtbaar' : 'zichtbaar';
  meldingTijd = setTimeout(() => { melding.className = ''; }, fout ? 9000 : 4000);
};

/* Het adres van het beheer met de geheime sleutel; opdrachten komen er met een & achter. */
const ADRES = location.pathname + location.search.split('&')[0];
const api = async (pad, inhoud) => {
  let antwoord;
  try {
    antwoord = await fetch(`${ADRES}&${pad}`, inhoud ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(inhoud) } : {});
  } catch {
    throw new Error('De server reageert niet. Probeer het zo nog eens.');
  }
  const d = await antwoord.json().catch(() => ({ fout: 'De server gaf geen leesbaar antwoord. Laad de pagina opnieuw.' }));
  if (antwoord.status === 401) { toonInloggen(); throw new Error('U bent uitgelogd. Log opnieuw in.'); }
  if (!antwoord.ok) throw Object.assign(new Error(d.fout), d);
  return d;
};
/* Voert iets uit terwijl de knop op slot zit, en laat een fout als melding zien. */
const probeer = async (doe, el) => {
  if (el) el.disabled = true;
  try { return await doe(); } catch (fout) { meld(fout.message, true); return undefined; } finally { if (el) el.disabled = false; }
};

const bevestig = (kop, tekst, ja, gevaar) => new Promise(klaar => {
  const sluit = w => { dialoog.close(); klaar(w); };
  dialoog.replaceChildren(maak('h2', {}, kop), maak('p', {}, tekst),
    maak('div', { className: 'knoppen' }, knop(ja, () => sluit(true), gevaar ? 'gevaar' : 'hoofd'), knop('Annuleren', () => sluit(false))));
  dialoog.oncancel = () => klaar(false);
  dialoog.showModal();
});
const magWeg = async () => {
  if (!gewijzigd) return true;
  const ja = await bevestig('Niet bewaard', 'U heeft iets gewijzigd en nog niet bewaard. Wilt u de wijziging weggooien?', 'Weggooien', true);
  if (ja) gewijzigd = false;
  return ja;
};

/* ---------- Inloggen ---------- */
const wachtwoordveld = (naam, label, nieuw) => maak('label', {}, label, maak('input', { type: 'password', name: naam, required: true, autocomplete: nieuw ? 'new-password' : 'current-password' }));
async function toonInloggen() {
  $('#menu').hidden = true;
  document.title = 'Beheer | The SAP Expert Base';
  const stand = await api('stand');
  const eerste = !stand.wachtwoord;
  const fout = maak('p', { className: 'foutregel', hidden: true, attr: { role: 'alert' } });
  const formulier = maak('form', { className: 'inlog', op: { submit: async e => {
    e.preventDefault();
    const invoer = Object.fromEntries(new FormData(formulier));
    fout.hidden = true;
    if (eerste && invoer.wachtwoord !== invoer.nogeens) { fout.textContent = 'De twee wachtwoorden zijn niet gelijk.'; fout.hidden = false; return; }
    try { await api(eerste ? 'instellen' : 'inloggen', invoer); await begin(); } catch (x) { fout.textContent = x.message; fout.hidden = false; }
  } } },
  maak('h1', {}, eerste ? 'Kies een wachtwoord' : 'Inloggen'),
  eerste && maak('p', {}, 'Dit is de eerste keer dat u het beheer opent. Kies een wachtwoord van minstens 10 tekens. Daarmee logt u voortaan in.'),
  maak('input', { type: 'text', name: 'gebruiker', value: 'beheerder', autocomplete: 'username', hidden: true }),
  wachtwoordveld('wachtwoord', 'Wachtwoord', eerste), eerste && wachtwoordveld('nogeens', 'Nog een keer', true), fout,
  maak('button', { type: 'submit', className: 'hoofd' }, eerste ? 'Wachtwoord instellen' : 'Inloggen'));
  scherm.className = '';
  scherm.replaceChildren(formulier);
  $('input[type=password]', formulier).focus();
}

function wijzigWachtwoord() {
  const fout = maak('p', { className: 'foutregel', hidden: true, attr: { role: 'alert' } });
  const formulier = maak('form', { op: { submit: async e => {
    e.preventDefault();
    try { await api('wachtwoord', Object.fromEntries(new FormData(formulier))); dialoog.close(); meld('Het nieuwe wachtwoord is ingesteld.'); } catch (x) { fout.textContent = x.message; fout.hidden = false; }
  } } }, maak('h2', {}, 'Wachtwoord wijzigen'), wachtwoordveld('oud', 'Huidig wachtwoord'), wachtwoordveld('nieuw', 'Nieuw wachtwoord, minstens 10 tekens', true), fout,
  maak('div', { className: 'knoppen' }, maak('button', { type: 'submit', className: 'hoofd' }, 'Wijzigen'), knop('Annuleren', () => dialoog.close())));
  dialoog.replaceChildren(formulier);
  dialoog.showModal();
}

/* De geheime link laten zien, kopiëren of vervangen. */
function toonLink() {
  const veld = maak('input', { value: location.origin + ADRES, readOnly: true, attr: { 'aria-label': 'Geheime link' }, op: { focus: () => veld.select() } });
  const kopieer = async e => {
    const el = e.currentTarget;
    try { await navigator.clipboard.writeText(veld.value); el.textContent = 'Gekopieerd'; } catch { veld.focus(); }
  };
  const vervang = async () => {
    dialoog.close();
    if (!await magWeg() || !await bevestig('Nieuwe geheime link', 'De oude link werkt daarna niet meer. Bewaar de nieuwe als bladwijzer.', 'Maak een nieuwe link')) return;
    await probeer(async () => { const { sleutel } = await api('nieuwe-link', {}); location.replace(`${location.pathname}?${sleutel}`); });
  };
  dialoog.replaceChildren(maak('h2', {}, 'Geheime link'), maak('p', {}, 'Alleen via deze link komt u bij het beheer. Hij staat nergens op de site. Bewaar hem als bladwijzer en deel hem niet.'), veld,
    maak('div', { className: 'knoppen' }, knop('Kopieer', kopieer, 'hoofd'), knop('Maak een nieuwe link', vervang), knop('Sluit', () => dialoog.close())));
  dialoog.showModal();
}

/* ---------- Lijst ---------- */
const past = r => (!soort || r.soort === soort) && zoek.toLowerCase().split(/\s+/).every(w => `${r.id} ${JSON.stringify([r.publiek, Object.values(r.contact), r.notitie])}`.toLowerCase().includes(w));
const wachttijd = r => {
  const dagen = Math.floor((Date.now() - new Date(r.gemaakt)) / 864e5);
  return dagen < 1 ? 'Vandaag' : dagen === 1 ? 'Gisteren' : `${dagen} dagen geleden`;
};
const label = r => {
  if (r.openbaar) return maak('span', { className: 'staat site' }, r.bron === 'voorbeeld' ? 'Voorbeeld op de site' : 'Op de site');
  return maak('span', { className: `staat ${r.status}` }, STATUS[r.status]);
};

function tekenLijst() {
  const [, , inBeeld] = BEELDEN.find(b => b[0] === beeld);
  const rijen = alles.filter(r => inBeeld(r) && past(r));
  const nieuw = alles.filter(BEELDEN[0][2]).length;
  document.title = `${nieuw ? `(${nieuw}) ` : ''}Beheer | The SAP Expert Base`;
  $('.beelden').replaceChildren(...BEELDEN.map(([naam, tekst, hoort]) => maak('button', { type: 'button', attr: { 'aria-pressed': naam === beeld }, op: { click: () => { beeld = naam; tekenLijst(); } } },
    tekst, maak('b', {}, String(alles.filter(hoort).length)))));
  const voorbeelden = alles.filter(r => r.openbaar && r.bron === 'voorbeeld').length;
  $('.lijst').replaceChildren(...[
    onveilig && maak('p', { className: 'uitleg' }, 'De map prive staat binnen de map van de site. Zet hem ernaast, naast httpdocs, dan kan niemand van buiten erbij.'),
    beeld === 'site' && voorbeelden && maak('div', { className: 'uitleg' }, maak('p', {}, `Er staan ${voorbeelden} voorbeelden klaar voor de site. Zodra er iets echts in een lijst staat, laat de site de voorbeelden uit die lijst weg.`),
      knop('Haal alle voorbeelden weg', haalVoorbeeldenWeg)),
    rijen.length ? maak('ul', {}, rijen.map(r => maak('li', {}, maak('a', { href: `#${r.id}`, attr: r.id === open?.id ? { 'aria-current': 'true' } : {} },
      maak('span', { className: 'rijtop' }, maak('span', {}, `${SOORT[r.soort]} ${r.id}`), label(r)),
      maak('b', {}, titel(r)),
      maak('span', { className: 'rijonder' }, maak('span', {}, van(r) || (r.bron === 'voorbeeld' ? 'Voorbeeld' : 'Geen contactgegevens')), maak('span', {}, r.status === 'nieuw' && r.gemaakt ? wachttijd(r) : r.gemaakt ? datum(r.gemaakt) : ''))))))
      : maak('p', { className: 'leeg' }, soort || zoek ? 'Niets gevonden met dit filter.' : LEEG[beeld]),
  ].filter(Boolean));
}

async function haalVoorbeeldenWeg(e) {
  const el = e.currentTarget;
  if (!await bevestig('Voorbeelden weghalen', 'De voorbeelden gaan van de site naar het archief. Lijsten zonder echte inzendingen zijn dan leeg.', 'Weghalen')) return;
  await probeer(async () => { await api('voorbeelden-weg', {}); await ververs(); meld('De voorbeelden zijn van de site gehaald.'); }, el);
}

async function voegToe(welke) {
  if (!await magWeg()) return;
  await probeer(async () => { const r = await api('nieuw', { soort: welke }); await ververs(); location.hash = r.id; });
}

function toonWerkplek() {
  $('#menu').hidden = false;
  scherm.className = 'werkplek';
  const toevoegen = maak('select', { attr: { 'aria-label': 'Zelf iets toevoegen' }, op: { change: e => { const w = e.target.value; e.target.value = ''; if (w) voegToe(w); } } },
    maak('option', { value: '' }, 'Zelf toevoegen'), ['vraag', 'aanbod', 'bedrijf'].map(s => maak('option', { value: s }, `Nieuw: ${SOORT[s].toLowerCase()}`)));
  scherm.replaceChildren(
    maak('section', { className: 'kolom', attr: { 'aria-label': 'Inzendingen' } },
      maak('div', { className: 'beelden', attr: { role: 'group', 'aria-label': 'Welke inzendingen' } }),
      maak('div', { className: 'filters' },
        maak('input', { type: 'search', placeholder: 'Zoek op naam, titel of ID', attr: { 'aria-label': 'Zoeken' }, op: { input: e => { zoek = e.target.value.trim(); tekenLijst(); } } }),
        maak('select', { attr: { 'aria-label': 'Soort' }, op: { change: e => { soort = e.target.value; tekenLijst(); } } }, maak('option', { value: '' }, 'Alle soorten'), Object.entries(SOORT).map(([s, n]) => maak('option', { value: s }, n))),
        toevoegen),
      maak('div', { className: 'lijst' })),
    maak('section', { className: 'detail', attr: { 'aria-label': 'Gekozen inzending', tabindex: '-1' } }));
  tekenLijst();
}

/* ---------- Eén inzending ---------- */
const deel = (kop, ...inhoud) => maak('section', { className: 'deel' }, maak('h2', {}, kop), ...inhoud);

function siteveld([naam, tekst, vorm, uitleg], waarde) {
  const kader = (...inhoud) => maak('label', { className: 'veld' }, maak('span', {}, tekst), ...inhoud, uitleg && maak('small', {}, uitleg));
  const lang = vorm === 'tweetalig-lang';
  if (vorm.startsWith('tweetalig')) {
    const vak = (taal, i) => maak(lang ? 'textarea' : 'input', { name: `${naam}.${taal}`, value: waarde[i], ...(lang ? { rows: 4 } : {}) });
    return maak('div', { className: 'paar' }, kader(vak('nl', 0)), maak('label', { className: 'veld' }, maak('span', {}, `${tekst.replace(/ \(.*/, '')} in het Engels`), vak('en', 1)));
  }
  if (vorm === 'meer') {
    return maak('fieldset', { className: 'veld breed' }, maak('legend', {}, tekst), maak('div', { className: `vakjes ${naam}` }, keuzes[naam].map(([w, n, groep]) => maak('label', { className: groep ? `g-${groep}` : '', title: n },
      maak('input', { type: 'checkbox', name: naam, value: w, checked: waarde.includes(w) }), maak('span', {}, groep ? code(w) : n)))));
  }
  if (vorm === 'keuze') return kader(maak('select', { name: naam }, maak('option', { value: '' }, 'Niet opgegeven'), keuzes[naam].map(([w, n]) => maak('option', { value: w, selected: w === waarde }, n))));
  if (vorm === 'regels') return kader(maak('textarea', { name: naam, rows: 3, value: waarde.map(p => p[0]).join('\n') }));
  if (vorm === 'janee') return maak('label', { className: 'veld janee' }, maak('input', { type: 'checkbox', name: naam, checked: waarde }), maak('span', {}, tekst));
  return kader(maak('input', { name: naam, value: vorm === 'maand' ? maandtekst(waarde) : Array.isArray(waarde) ? waarde[0] : waarde }));
}

function ingevuld(formulier, r) {
  const d = new FormData(formulier), publiek = {};
  (VELDEN[r.soort] || []).forEach(([naam, , vorm]) => {
    publiek[naam] = vorm.startsWith('tweetalig') ? [d.get(`${naam}.nl`), d.get(`${naam}.en`)] : vorm === 'meer' ? d.getAll(naam) : vorm === 'janee' ? d.has(naam) : d.get(naam);
  });
  return { publiek, contact: Object.fromEntries(Object.keys(CONTACT).map(n => [n, d.get(`contact.${n}`)])), notitie: d.get('notitie'), gewijzigd: r.gewijzigd };
}

/* Welke consultants bij een vraag passen en andersom: hoe meer modules en branches gelijk, hoe hoger. */
function passend(r) {
  const ander = { vraag: 'aanbod', aanbod: 'vraag' }[r.soort];
  const gelijk = (a, b) => a.filter(x => b.includes(x));
  return alles.filter(x => x.soort === ander && ['nieuw', 'behandeling'].includes(x.status) && (x.bron === 'voorbeeld') === (r.bron === 'voorbeeld'))
    .map(x => ({ x, modules: gelijk(r.publiek.modules, x.publiek.modules), branches: gelijk(r.publiek.branches, x.publiek.branches) }))
    .filter(p => p.modules.length).sort((a, b) => b.modules.length - a.modules.length || b.branches.length - a.branches.length).slice(0, 5);
}
const verwijzing = (r, extra) => maak('li', {}, maak('a', { href: `#${r.id}` }, maak('b', {}, titel(r)), maak('span', {}, [`${SOORT[r.soort]} ${r.id}`, van(r)].filter(Boolean).join(', '))), extra);

/* Een e-mail klaarzetten in het eigen mailprogramma. De beheerder leest hem na en verstuurt hem zelf. */
function mailtje(r, aan) {
  const ander = vind(r.hoort_bij), { contact: c, publiek: p } = r;
  const regels = [['Naam', c.naam], ['Bedrijf', c.bedrijf], ['Telefoon', c.telefoon], ['E-mail', c.email]];
  const op = { inzender: [c, `Uw inzending ${r.id} bij de SAP Expert Base`, []] };
  if (aan === 'opdrachtgever') {
    op[aan] = [ander?.contact, `Kandidaat voor uw aanvraag ${r.hoort_bij}`, ['Op uw aanvraag bij de SAP Expert Base heeft deze consultant gereageerd:', '',
      ...[['Profiel', p.titel[0]], ['Modules', p.modules.map(code).join(', ')], ['Beschikbaar', maandtekst(p.van)], ['Ervaring', keuzes.ervaring.find(k => k[0] === p.ervaring)?.[1]], ...regels].filter(x => x[1]).map(x => x.join(': '))]];
  } else if (aan === 'consultant') {
    op[aan] = [ander?.contact, `Een opdrachtgever heeft interesse in uw profiel ${r.hoort_bij}`, ['Een opdrachtgever heeft interesse in uw profiel bij de SAP Expert Base:', '', ...regels.filter(x => x[1]).map(x => x.join(': '))]];
  }
  const [naar, onderwerp, inhoud] = op[aan];
  if (!naar?.email) { meld(ander ? `Van de ${aan} is geen e-mailadres bekend.` : `Inzending ${r.hoort_bij ?? ''} bestaat niet, dus de ${aan} is niet bekend.`, true); return; }
  const tekst = [`Goedendag${naar.naam ? ` ${naar.naam}` : ''},`, '', ...inhoud, '', 'Met vriendelijke groet,', 'The SAP Expert Base'].join('\r\n');
  location.href = `mailto:${encodeURIComponent(naar.email)}?subject=${encodeURIComponent(onderwerp)}&body=${encodeURIComponent(tekst)}`;
  probeer(async () => { const na = await api(`inzending/${r.id}/actie`, { actie: 'mail', aan }); if (!gewijzigd) toonDetail(na); });
}

function acties(r) {
  const doe = (actie, gelukt) => e => werk(e.currentTarget, async () => { const na = await api(`inzending/${r.id}/actie`, actie); await ververs(); toonDetail(na); meld(gelukt); });
  const status = (s, tekst) => knop(tekst, doe({ actie: 'status', status: s }, `Verplaatst naar ${STATUS[s].toLowerCase()}.`));
  const loopt = ['nieuw', 'behandeling'].includes(r.status);
  return maak('div', { className: 'knoppen acties' }, [
    r.soort === 'reactie' && loopt && knop('Mail naar opdrachtgever', () => mailtje(r, 'opdrachtgever'), 'hoofd'),
    r.soort === 'interesse' && loopt && knop('Mail naar consultant', () => mailtje(r, 'consultant'), 'hoofd'),
    LIJSTPAGINA[r.soort] && !r.openbaar && knop('Zet op de site', doe({ actie: 'plaats' }, 'Deze inzending staat nu op de site.'), 'hoofd'),
    r.openbaar && knop('Haal van de site', doe({ actie: 'haal-weg' }, 'Deze inzending is van de site gehaald.')),
    r.openbaar && maak('a', { className: 'knop', href: `../${LIJSTPAGINA[r.soort]}.html?id=${r.id}`, target: '_blank', rel: 'noopener' }, 'Bekijk op de site'),
    r.contact.email && knop('Mail de inzender', () => mailtje(r, 'inzender')),
    r.status === 'nieuw' && status('behandeling', 'Neem in behandeling'),
    loopt && status('klaar', 'Afgehandeld'), loopt && status('archief', 'Naar archief'),
    !loopt && status('behandeling', 'Heropenen'),
  ]);
}

/* Bewaart eerst wat er gewijzigd is, en doet dan de rest. */
const werk = (el, doe) => probeer(async () => { if (gewijzigd) await bewaar(); await doe(); }, el);
async function bewaar() {
  const formulier = $('.detail form');
  $$('[aria-invalid]', formulier).forEach(x => x.removeAttribute('aria-invalid'));
  try {
    const na = await api(`inzending/${open.id}/bewaar`, ingevuld(formulier, open));
    gewijzigd = false;
    return na;
  } catch (fout) {
    const veld = fout.veld && formulier.elements[fout.veld];
    if (veld) { veld.setAttribute('aria-invalid', 'true'); veld.focus(); }
    throw fout;
  }
}

async function verwijder(r, el) {
  if (!await bevestig('Definitief verwijderen', `${SOORT[r.soort]} ${r.id} wordt met alle contactgegevens en notities gewist. Dit kan niet ongedaan worden gemaakt.`, 'Verwijderen', true)) return;
  await probeer(async () => { await api(`inzending/${r.id}/verwijder`, {}); gewijzigd = false; open = null; await ververs(); history.replaceState(null, '', ADRES); toonDetail(null); meld('De inzending is verwijderd.'); }, el);
}

function toonDetail(r) {
  const vak = $('.detail');
  open = r;
  gewijzigd = false;
  scherm.classList.toggle('open', !!r);
  tekenLijst();
  if (!r) { vak.replaceChildren(maak('p', { className: 'leeg' }, 'Kies links een inzending om hem te bekijken, aan te passen of af te handelen.')); return; }
  const velden = VELDEN[r.soort], ander = vind(r.hoort_bij), reacties = alles.filter(x => x.hoort_bij === r.id), paren = velden && r.soort !== 'bedrijf' ? passend(r) : [];
  const bewaarbalk = maak('div', { className: 'bewaarbalk', hidden: true }, maak('span', {}, 'Nog niet bewaard'), maak('button', { type: 'submit', className: 'hoofd' }, 'Bewaar'), knop('Maak ongedaan', () => toonDetail(open)));
  const formulier = maak('form', { op: {
    input: () => { gewijzigd = true; bewaarbalk.hidden = false; },
    submit: e => { e.preventDefault(); probeer(async () => { const na = await bewaar(); await ververs(); toonDetail(na); meld('Bewaard.'); }, e.submitter); },
  } },
  deel('Contactgegevens', maak('p', { className: 'toelichting' }, 'Alleen zichtbaar in het beheer.'), maak('div', { className: 'velden' }, Object.entries(CONTACT).map(([n, tekst]) => maak('label', { className: 'veld' }, maak('span', {}, tekst),
    maak('input', { name: `contact.${n}`, value: r.contact[n] ?? '', autocomplete: 'off' })))),
  maak('p', { className: 'snel' }, r.contact.telefoon && maak('a', { className: 'knop', href: `tel:${r.contact.telefoon.replace(/[^\d+]/g, '')}` }, `Bel ${r.contact.telefoon}`))),
  velden && deel('Tekst voor de site', !r.openbaar && r.mist.length && maak('ul', { className: 'mist' }, r.mist.map(m => maak('li', {}, m))), maak('div', { className: 'velden' }, velden.map(v => siteveld(v, r.publiek[v[0]])))),
  deel('Notitie', maak('textarea', { name: 'notitie', rows: 3, value: r.notitie, placeholder: 'Bijvoorbeeld wat u aan de telefoon heeft afgesproken', attr: { 'aria-label': 'Notitie' } })), bewaarbalk);
  vak.replaceChildren(...[
    maak('a', { className: 'terug', href: '#' }, 'Terug naar de lijst'),
    maak('header', {}, maak('p', {}, `${SOORT[r.soort]} ${r.id}, ${r.bron === 'voorbeeld' ? 'voorbeeld' : datum(r.gemaakt, r.bron !== 'oud').toLowerCase()}`, label(r)), maak('h1', {}, titel(r)), velden && codes(r.publiek.modules)),
    r.bron === 'oud' && maak('p', { className: 'uitleg' }, 'Deze inzending komt uit de oude database. Vraag eerst of de gegevens nog kloppen en of ze op de site mogen.'),
    acties(r),
    ['reactie', 'interesse'].includes(r.soort) && deel(r.soort === 'reactie' ? 'Reactie op deze vraag' : 'Interesse in deze consultant', ander ? maak('ul', { className: 'verwijzingen' }, verwijzing(ander)) : maak('p', {}, `Inzending ${r.hoort_bij ?? ''} staat niet in het beheer.`)),
    reacties.length && deel('Reacties hierop', maak('ul', { className: 'verwijzingen' }, reacties.map(x => verwijzing(x, label(x))))),
    paren.length && deel(r.soort === 'vraag' ? 'Consultants die hierbij passen' : 'Vragen die hierbij passen', maak('ul', { className: 'verwijzingen' }, paren.map(p => verwijzing(p.x, codes(p.modules))))),
    formulier,
    r.formulier.length && deel('Zo is het ingevuld', maak('dl', {}, r.formulier.map(([kop, w]) => maak('div', {}, maak('dt', {}, kop), maak('dd', {}, w))))),
    deel('Verloop', maak('ol', { className: 'verloop' }, r.verloop.map(v => maak('li', {}, maak('time', { dateTime: v.tijd }, datum(v.tijd, true)), v.wat)), !r.verloop.length && maak('li', {}, 'Nog niets gebeurd.'))),
    maak('p', { className: 'weg' }, knop('Definitief verwijderen', e => verwijder(r, e.currentTarget), 'gevaar')),
  ].filter(Boolean));
}

/* ---------- Begin ---------- */
async function ververs() {
  ({ inzendingen: alles, keuzes, onveilig } = await api('inzendingen'));
}
/* Het nummer in het adres bepaalt welke inzending openstaat; de knop Terug van de browser werkt dus ook. */
async function volgAdres() {
  const id = +location.hash.slice(1);
  if (id === (open?.id || 0)) return;
  if (!await magWeg()) { history.replaceState(null, '', `#${open.id}`); return; }
  const r = id ? await probeer(() => api(`inzending/${id}`)) : null;
  toonDetail(r || null);
  if (r) { scrollTo(0, 0); $('.detail').focus({ preventScroll: true }); }
}
async function begin() {
  await ververs();
  open = null;
  if (!alles.some(BEELDEN[0][2]) && beeld === 'nieuw' && alles.some(BEELDEN[1][2])) beeld = 'behandeling';
  toonWerkplek();
  toonDetail(null);
  await volgAdres();
}

$('#uitloggen').addEventListener('click', async () => { if (await magWeg()) await probeer(async () => { await api('uitloggen', {}); await toonInloggen(); }); });
$('#wachtwoord').addEventListener('click', wijzigWachtwoord);
$('#link').addEventListener('click', toonLink);
addEventListener('hashchange', volgAdres);
addEventListener('beforeunload', e => { if (gewijzigd) e.preventDefault(); });
/* Elke halve minuut kijken of er iets nieuws is, zonder het geopende formulier aan te raken. */
setInterval(async () => {
  if (document.hidden || !$('.lijst')) return;
  const wasNieuw = new Set(alles.map(r => r.id));
  try { await ververs(); } catch { return; }
  tekenLijst();
  const erbij = alles.filter(r => !wasNieuw.has(r.id)).length;
  if (erbij) meld(erbij === 1 ? 'Er is een nieuwe inzending.' : `Er zijn ${erbij} nieuwe inzendingen.`);
}, 30000);

scherm.replaceChildren(maak('p', { className: 'leeg' }, 'Laden'));
try { if ((await api('stand')).ingelogd) await begin(); else await toonInloggen(); } catch (fout) { scherm.replaceChildren(maak('p', { className: 'leeg' }, fout.message)); }
