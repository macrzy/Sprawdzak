// Baner zgody i Google Analytics 4. Bez zgody nic z Google nie jest ladowane.
// Aby wlaczyc statystyki, wystarczy wpisac identyfikator, np. 'G-AB12CD34EF'.
(() => {
  const ID = '';
  const KLUCZ = 'zgoda-statystyki', WAZNA = 180 * 864e5;
  const czytaj = () => { try { const z = JSON.parse(localStorage.getItem(KLUCZ)); return z && typeof z.tak === 'boolean' && Date.now() - z.kiedy < WAZNA ? z : null; } catch { return null; } };
  const zapisz = tak => { try { localStorage.setItem(KLUCZ, JSON.stringify({ tak, kiedy: Date.now() })); } catch {} };
  const mamId = /^G-[A-Z0-9]{6,}$/.test(ID);
  let dziala = false, pasek = null, wroc = null;

  function wlacz() {
    if (!mamId) return;
    window['ga-disable-' + ID] = false;
    if (dziala) return;
    dziala = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { dataLayer.push(arguments); };
    gtag('consent', 'default', { analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });
    gtag('js', new Date());
    gtag('config', ID, { cookie_expires: WAZNA / 1000, allow_google_signals: false, allow_ad_personalization_signals: false });
    const s = document.createElement('script');
    s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + ID;
    document.head.append(s);
  }
  function wylacz() {
    if (mamId) window['ga-disable-' + ID] = true;
    const d = location.hostname.replace(/^www\./, '');
    for (const c of document.cookie.split(';')) {
      const n = c.split('=')[0].trim();
      if (n === '_ga' || n.startsWith('_ga_')) for (const x of ['', '; domain=.' + d, '; domain=' + location.hostname]) document.cookie = n + '=; Max-Age=0; path=/' + x;
    }
  }
  const zdarzenie = (n, p) => { if (dziala && !window['ga-disable-' + ID]) gtag('event', n, p || {}); };

  function schowaj() { if (pasek) pasek.remove(); pasek = null; if (wroc) wroc.focus(); wroc = null; }
  function wybierz(tak) { zapisz(tak); tak ? wlacz() : wylacz(); schowaj(); }
  function pokaz(reczne) {
    if (pasek) return;
    pasek = document.createElement('section');
    pasek.id = 'zgoda'; pasek.setAttribute('aria-label', 'Zgoda na statystyki'); pasek.tabIndex = -1;
    const z = czytaj();
    pasek.innerHTML = '<style>#zgoda{position:fixed;z-index:60;left:16px;bottom:16px;width:min(440px,calc(100vw - 32px));box-sizing:border-box;padding:20px;border-radius:20px;background:#fff;color:#1d2226;box-shadow:0 8px 40px #1d222640;font:16px/1.45 Archivo,Arial,sans-serif}#zgoda p{margin:0 0 14px;max-width:none;font-size:16px}#zgoda a{color:inherit}#zgoda div{display:grid;grid-template-columns:1fr 1fr;gap:10px}#zgoda button{min-height:48px;padding:8px;border:0;border-radius:999px;background:#1d2226;color:#fff;font:600 16px/1.2 Archivo,Arial,sans-serif;cursor:pointer}#zgoda :focus-visible{outline:3px solid #f2b705;outline-offset:3px}#zgoda:focus{outline:0}@media print{#zgoda{display:none}}</style>'
      + '<p><strong>Statystyki odwiedzin.</strong> Czy zgadzają się Państwo na pliki cookies Google Analytics? Służą tylko do liczenia odwiedzin i kontaktów ze strony. Bez zgody strona działa tak samo. <a href="polityka-prywatnosci.html#cookies">Szczegóły</a></p>'
      + (reczne && z ? '<p>Obecny wybór: ' + (z.tak ? 'zgoda' : 'brak zgody') + '.</p>' : '')
      + '<div><button type="button" data-w="0">Nie zgadzam się</button><button type="button" data-w="1">Zgadzam się</button></div>';
    pasek.addEventListener('click', e => { const b = e.target.closest('[data-w]'); if (b) wybierz(b.dataset.w === '1'); });
    document.body.append(pasek);
    if (reczne) pasek.focus();
  }

  document.addEventListener('click', e => {
    const u = e.target.closest('[data-zgoda]');
    if (u) { wroc = u; pokaz(true); return; }
    const a = e.target.closest('a[href]'); if (!a) return;
    const h = a.getAttribute('href');
    if (h.startsWith('tel:')) zdarzenie('klik_telefon');
    else if (h.startsWith('https://wa.me')) zdarzenie('klik_whatsapp');
    else if (h.startsWith('sms:')) zdarzenie('klik_sms');
  });
  document.addEventListener('zgloszenie-wyslane', e => zdarzenie('generate_lead', { rodzaj: e.detail }));

  const z = czytaj();
  if (!z) pokaz(false); else if (z.tak) wlacz();
})();
