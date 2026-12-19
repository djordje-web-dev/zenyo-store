/**
 * Otvaranje i zatvaranje malih panela (za sada: broj telefona u zaglavlju).
 * Dugme sa data-zy-toggle="ID" pokazuje ili sakriva element sa tim ID-jem.
 * Panel se zatvara i klikom van njega ili tasterom Esc.
 */
(function () {
  'use strict';

  var open = null; // { button, panel }

  function close() {
    if (!open) return;
    open.panel.hidden = true;
    open.button.setAttribute('aria-expanded', 'false');
    open = null;
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-zy-toggle]');
    if (button) {
      var panel = document.getElementById(button.getAttribute('data-zy-toggle'));
      if (!panel) return;
      var wasOpen = open && open.panel === panel;
      close();
      if (!wasOpen) {
        panel.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        open = { button: button, panel: panel };
      }
      return;
    }
    if (open && !open.panel.contains(event.target)) close();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && open) {
      var button = open.button;
      close();
      button.focus();
    }
  });
})();

/**
 * Pocetna: dugme koje zaustavlja i pusta video u pozadini.
 * Ako je posetilac u podesavanjima uredjaja trazio "manje pokreta", video od pocetka stoji.
 */
(function () {
  'use strict';

  var button = document.querySelector('[data-zy-video-toggle]');
  var video = document.querySelector('.zy-hero__video');
  if (!button || !video || video.tagName !== 'VIDEO') return;

  function show() {
    var paused = video.paused;
    button.classList.toggle('is-paused', paused);
    button.setAttribute('aria-label', button.getAttribute(paused ? 'data-label-play' : 'data-label-pause'));
  }

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    video.removeAttribute('autoplay');
    video.pause();
  }
  button.addEventListener('click', function () {
    if (video.paused) { video.play(); } else { video.pause(); }
  });
  video.addEventListener('play', show);
  video.addEventListener('pause', show);
  show();
})();

/**
 * Obavestenje o kolacicima. Sajt koristi samo neophodne kolacice (korpa, naplata), pa je ovo
 * obavestenje, a ne trazenje pristanka. Kad posetilac klikne dugme, to pamtimo u pregledacu
 * (localStorage, ne kolacic) i obavestenje se vise ne prikazuje.
 */
(function () {
  'use strict';

  var box = document.getElementById('zy-cookie');
  if (!box) return;
  var seen = false;
  try { seen = window.localStorage.getItem('zyCookieNotice') === '1'; } catch (e) {}
  if (seen) return;

  box.hidden = false;
  box.querySelector('[data-zy-cookie-ok]').addEventListener('click', function () {
    box.hidden = true;
    try { window.localStorage.setItem('zyCookieNotice', '1'); } catch (e) {}
  });
})();

/**
 * Sendvic meni na telefonu (inc/menu.php). Dugme sa tri crte otvara meni preko celog ekrana.
 * Grupa otvara svoj ekran; "Nazad" vraca na prvi. Zatvara se na X ili Esc (Esc sa ekrana grupe prvo vraca nazad).
 * Dok je meni otvoren, stranica ispod se ne pomera.
 */
(function () {
  'use strict';

  var menu = document.getElementById('zy-menu');
  var burger = document.querySelector('[data-zy-menu-open]');
  if (!menu || !burger) return;

  var panels = menu.querySelectorAll('[data-zy-menu-panel]');
  var current = 'top';

  // name: koji ekran se prikazuje. from: sa kog ekrana se dolazi (da fokus sa tastature ostane na pravom mestu).
  function show(name, from) {
    current = name;
    Array.prototype.forEach.call(panels, function (panel) {
      panel.hidden = panel.getAttribute('data-zy-menu-panel') !== name;
    });
    var panel = menu.querySelector('[data-zy-menu-panel="' + name + '"]');
    if (!panel) return;
    panel.scrollTop = 0;
    if (from === undefined) return;
    var target = name === 'top' ? panel.querySelector('[data-zy-menu-go="' + from + '"]') : panel.querySelector('[data-zy-menu-back]');
    if (target) target.focus();
  }

  function open() {
    show('top');
    menu.hidden = false;
    document.documentElement.classList.add('zy-menu-open');
    burger.setAttribute('aria-expanded', 'true');
    menu.querySelector('[data-zy-menu-close]').focus();
  }

  function close() {
    menu.hidden = true;
    document.documentElement.classList.remove('zy-menu-open');
    burger.setAttribute('aria-expanded', 'false');
    burger.focus();
  }

  burger.addEventListener('click', open);

  menu.addEventListener('click', function (event) {
    var go = event.target.closest('[data-zy-menu-go]');
    if (go) { show(go.getAttribute('data-zy-menu-go'), 'top'); return; }
    if (event.target.closest('[data-zy-menu-back]')) { show('top', current); return; }
    if (event.target.closest('[data-zy-menu-close]')) close();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape' || menu.hidden) return;
    if (current !== 'top') { show('top', current); } else { close(); }
  });

  // Okretanje telefona ili sirenje prozora preko granice za telefon: meni se zatvara, da stranica ne ostane zakljucana.
  window.matchMedia('(max-width: 700px)').addEventListener('change', function (query) {
    if (!query.matches && !menu.hidden) close();
  });

  // Povratak na stranicu dugmetom "nazad" u pregledacu: meni ne sme da ostane otvoren preko nje.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted && !menu.hidden) close();
  });
})();
