/**
 * Site public Dream Digital (design « Proposition C · style Dialo »).
 * Comportements pilotés par attributs data-* posés dans les vues Blade site/* :
 * méga-menu, menu mobile, disclosures, filtres, onglets, impression, cookies, formulaires.
 * Pas de dépendance : le HTML est complet sans JS, ce script n'ajoute que l'interaction.
 */

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

/* Applique une liste de déclarations CSS « prop: val; prop: val ». */
function applyStyle(el, decl) {
  if (!decl) return;
  decl.split(';').forEach(part => {
    const i = part.indexOf(':');
    if (i < 0) return;
    el.style.setProperty(part.slice(0, i).trim(), part.slice(i + 1).trim());
  });
}

function setPressed(btn, on) {
  btn.setAttribute('aria-pressed', on ? 'true' : 'false');
  applyStyle(btn, on ? btn.dataset.stOn : btn.dataset.stOff);
}

const flagBase = () => document.body?.dataset.flagBase || '/img/flags/';

/* ---------- Fiche d'aperçu (méga-menu et menu mobile) ---------- */
function fillPreview(root, d) {
  if (!root || !d) return;
  const set = (sel, fn) => {
    const el = $(sel, root);
    if (el) fn(el);
  };
  set('[data-preview-title]', el => (el.textContent = d.title || ''));
  set('[data-preview-desc]', el => (el.textContent = d.desc || ''));
  set('[data-preview-eyebrow]', el => (el.textContent = d.eyebrow || ''));
  set('[data-preview-icon]', el => el.setAttribute('d', d.icon || ''));
  set('[data-preview-icon-wrap]', el => (el.hidden = !!d.office));
  set('[data-preview-office]', el => {
    el.hidden = !d.office;
    const flag = el.querySelector('[data-preview-flag]');
    if (flag && d.office) flag.src = `${flagBase()}${String(d.office).toLowerCase()}.svg`;
  });
  set('[data-preview-badges]', el => {
    el.replaceChildren(
      ...(d.badges || []).map(b => {
        const s = document.createElement('span');
        s.className = 'site-pill-dark';
        s.textContent = b;
        return s;
      })
    );
  });
  set('[data-preview-benefits]', el => {
    el.replaceChildren(
      ...(d.benefits || []).map(b => {
        const li = document.createElement('li');
        li.className = 'site-benefit';
        li.textContent = b;
        return li;
      })
    );
  });
  set('[data-preview-more]', el => el.setAttribute('href', d.more || '#'));
  set('[data-preview-cta]', el => {
    el.hidden = !d.cta;
    el.textContent = d.cta || '';
    el.setAttribute('href', d.ctaHref || '#');
  });
}

function readItem(el, attr) {
  try {
    return JSON.parse(el.getAttribute(attr) || 'null');
  } catch (e) {
    return null;
  }
}

/* ---------- Méga-menu desktop ---------- */
function initMegaMenu() {
  const header = $('[data-site-header]');
  if (!header) return;
  const triggers = $$('[data-mega-trigger]', header);
  const backdrop = $('[data-mega-close]');
  let openId = null;
  let closeTimer = null;
  const hover = window.matchMedia('(hover: hover)').matches;

  const panelOf = id => $(`[data-mega-panel="${CSS.escape(id)}"]`, header);
  const triggerOf = id => $(`[data-mega-trigger="${CSS.escape(id)}"]`, header);

  function close(focusTrigger = false) {
    if (!openId) return;
    const p = panelOf(openId);
    const t = triggerOf(openId);
    if (p) p.hidden = true;
    if (t) {
      t.setAttribute('aria-expanded', 'false');
      if (focusTrigger) t.focus();
    }
    if (backdrop) backdrop.hidden = true;
    openId = null;
  }

  function open(id) {
    clearTimeout(closeTimer);
    if (openId === id) return;
    close();
    const p = panelOf(id);
    const t = triggerOf(id);
    if (!p || !t) return;
    p.hidden = false;
    t.setAttribute('aria-expanded', 'true');
    if (backdrop) backdrop.hidden = false;
    openId = id;
  }

  triggers.forEach(t => {
    const id = t.dataset.megaTrigger;
    t.addEventListener('click', () => (openId === id ? close() : open(id)));
    t.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        open(id);
        const first = $('[data-mega-item]', panelOf(id));
        if (first) first.focus();
      }
    });
    if (hover) {
      t.addEventListener('mouseenter', () => open(id));
      t.addEventListener('mouseleave', () => {
        closeTimer = setTimeout(() => close(), 220);
      });
    }
  });

  $$('[data-mega-panel]', header).forEach(p => {
    if (hover) {
      p.addEventListener('mouseenter', () => clearTimeout(closeTimer));
      p.addEventListener('mouseleave', () => {
        closeTimer = setTimeout(() => close(), 220);
      });
    }
    const preview = $('[data-preview]', p);
    const items = $$('[data-mega-item]', p);
    const show = item => {
      items.forEach(i => i.classList.toggle('is-on', i === item));
      fillPreview(preview, readItem(item, 'data-mega-item'));
    };
    items.forEach(item => {
      item.addEventListener('mouseenter', () => show(item));
      item.addEventListener('focus', () => show(item));
    });
  });

  if (backdrop) backdrop.addEventListener('click', () => close());
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && openId) close(true);
  });
  document.addEventListener('click', e => {
    if (openId && !header.contains(e.target) && e.target !== backdrop) close();
  });
  header.addEventListener('focusout', e => {
    if (openId && e.relatedTarget && !header.contains(e.relatedTarget)) close();
  });
}

/* ---------- Menu mobile progressif ---------- */
function initMobileMenu() {
  const menu = $('[data-mobile-menu]');
  const openBtn = $('[data-mobile-open]');
  if (!menu || !openBtn) return;
  const back = $('[data-mobile-back]', menu);
  const title = $('[data-mobile-title]', menu);
  const baseTitle = title ? title.textContent : '';
  const levels = $$('[data-mobile-level]', menu);
  const preview = $('[data-mobile-level="3"] [data-preview]', menu);
  const stack = [];

  function show(level) {
    levels.forEach(l => (l.hidden = l !== level));
    if (back) back.hidden = stack.length === 0;
    if (title) title.textContent = level.dataset.title || (stack.length ? title.textContent : baseTitle);
    menu.scrollTop = 0;
  }

  function openMenu() {
    stack.length = 0;
    menu.hidden = false;
    document.body.style.overflow = 'hidden';
    openBtn.setAttribute('aria-expanded', 'true');
    show(levels[0]);
    const c = $('[data-mobile-close]', menu);
    if (c) c.focus();
  }

  function closeMenu() {
    menu.hidden = true;
    document.body.style.overflow = '';
    openBtn.setAttribute('aria-expanded', 'false');
    openBtn.focus();
  }

  openBtn.addEventListener('click', openMenu);
  $$('[data-mobile-close]', menu).forEach(b => b.addEventListener('click', closeMenu));
  $$('[data-mobile-open-entry]', menu).forEach(b =>
    b.addEventListener('click', () => {
      const lvl = $(`[data-mobile-level="1"][data-entry="${CSS.escape(b.dataset.mobileOpenEntry)}"]`, menu);
      if (!lvl) return;
      stack.push(levels.find(l => !l.hidden));
      show(lvl);
    })
  );
  $$('[data-mobile-item]', menu).forEach(b =>
    b.addEventListener('click', () => {
      const d = readItem(b, 'data-mobile-item');
      const lvl = $('[data-mobile-level="3"]', menu);
      if (!d || !lvl) return;
      fillPreview(preview, d);
      lvl.dataset.title = d.title || '';
      stack.push(levels.find(l => !l.hidden));
      show(lvl);
    })
  );
  if (back)
    back.addEventListener('click', () => {
      const prev = stack.pop();
      if (prev) show(prev);
    });
  menu.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeMenu();
  });
}

/* ---------- Disclosures (FAQ, colonnes du pied de page) ---------- */
function initDisclosures() {
  $$('[data-disclosure]').forEach(box => {
    const btn = $('[data-disclosure-toggle]', box);
    const panel = $('[data-disclosure-panel]', box);
    const sign = $('[data-disclosure-sign]', box);
    if (!btn || !panel) return;
    btn.addEventListener('click', () => {
      const open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      panel.hidden = !open;
      if (sign) sign.textContent = open ? '−' : '+';
    });
  });
}

/* ---------- Filtres (puces + recherche) ---------- */
function norm(s) {
  return (s || '')
    .toString()
    .toLowerCase()
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '');
}

function initFilters() {
  $$('[data-filter-scope]').forEach(scope => {
    const chips = $$('[data-filter-chip]', scope);
    const search = $('[data-filter-search]', scope);
    const items = $$('[data-filter-item]', scope);
    const empty = $('[data-filter-empty]', scope);
    const count = $('[data-filter-count]', scope);
    const groups = $$('[data-filter-group]', scope);
    let key = (chips.find(c => c.getAttribute('aria-pressed') === 'true') || {}).dataset?.filterChip || 'all';

    function apply() {
      const q = norm(search ? search.value.trim() : '');
      let shown = 0;
      items.forEach(it => {
        const cats = (it.dataset.cat || '').split(/\s+/);
        const okCat = key === 'all' || cats.includes(key);
        const hay = norm(it.dataset.search || it.textContent);
        const okQ = !q || q.split(/\s+/).every(w => hay.includes(w));
        it.hidden = !(okCat && okQ);
        if (!it.hidden) shown++;
      });
      groups.forEach(g => {
        g.hidden = !$$('[data-filter-item]', g).some(i => !i.hidden);
      });
      if (empty) empty.hidden = shown > 0;
      if (count) count.textContent = String(shown);
      // Compteurs par puce (page Recherche) : résultats de la recherche courante dans chaque rubrique.
      chips.forEach(c => {
        const cc = $('[data-chip-count]', c);
        if (!cc) return;
        const k = c.dataset.filterChip;
        cc.textContent = String(
          items.filter(it => {
            const okCat = k === 'all' || (it.dataset.cat || '').split(/\s+/).includes(k);
            const hay = norm(it.dataset.search || it.textContent);
            return okCat && (!q || q.split(/\s+/).every(w => hay.includes(w)));
          }).length
        );
      });
    }

    chips.forEach(c =>
      c.addEventListener('click', () => {
        key = c.dataset.filterChip;
        chips.forEach(o => setPressed(o, o === c));
        apply();
      })
    );
    if (search) search.addEventListener('input', apply);
    // Recherche : le formulaire GET garde son comportement serveur ; on filtre en direct en plus.
    if (search || chips.length) apply();
  });
}

/* ---------- Onglets ---------- */
function initTabs() {
  $$('[data-tabs]').forEach(box => {
    const tabs = $$('[data-tab]', box).filter(t => t.closest('[data-tabs]') === box);
    const panels = $$('[data-tab-panel]', box).filter(p => p.closest('[data-tabs]') === box);
    if (!tabs.length) return;
    function select(tab, focus) {
      const id = tab.dataset.tab;
      tabs.forEach(t => {
        const on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        applyStyle(t, on ? t.dataset.stOn : t.dataset.stOff);
      });
      panels.forEach(p => (p.hidden = p.dataset.tabPanel !== id));
      if (focus) tab.focus();
    }
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => select(t));
      t.addEventListener('keydown', e => {
        let n = null;
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') n = tabs[(i + 1) % tabs.length];
        if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') n = tabs[(i - 1 + tabs.length) % tabs.length];
        if (e.key === 'Home') n = tabs[0];
        if (e.key === 'End') n = tabs[tabs.length - 1];
        if (n) {
          e.preventDefault();
          select(n, true);
        }
      });
    });
  });
}

/* ---------- Impression ---------- */
function initPrint() {
  $$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
}

/* ---------- Sélecteur de langue ----------
 * Liste déroulante avec drapeaux ; le choix est mémorisé un an dans le cookie
 * dd_locale (préférence de langue, nécessaire au fonctionnement du site),
 * relu par le serveur sur « / » avant la détection navigateur puis pays. */
function rememberLocale(locale) {
  if (!['fr', 'en'].includes(locale)) return;
  const secure = location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `dd_locale=${locale}; Max-Age=${60 * 60 * 24 * 365}; Path=/; SameSite=Lax${secure}`;
}

function initLangSwitch() {
  $$('[data-lang-choice]').forEach(a => a.addEventListener('click', () => rememberLocale(a.dataset.langChoice)));
  const root = $('[data-lang-switch]');
  if (!root) return;
  const btn = $('[data-lang-toggle]', root);
  const menu = $('[data-lang-menu]', root);
  const items = () => $$('a', menu);
  const open = on => {
    menu.hidden = !on;
    btn.setAttribute('aria-expanded', on ? 'true' : 'false');
  };
  btn.addEventListener('click', () => {
    const on = menu.hidden;
    open(on);
    if (on) (menu.querySelector('[aria-current="true"]') || items()[0])?.focus();
  });
  root.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !menu.hidden) {
      open(false);
      btn.focus();
    }
    if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !menu.hidden) {
      e.preventDefault();
      const list = items();
      const i = list.indexOf(document.activeElement);
      list[(i + (e.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length]?.focus();
    }
  });
  document.addEventListener('click', e => {
    if (!root.contains(e.target)) open(false);
  });
}

/* ---------- Bandeau cookies ---------- */
const COOKIE_KEY = 'dd-cookie-consent';
function initCookies() {
  const banner = $('[data-cookie-banner]');
  if (!banner) return;
  let stored = null;
  try {
    stored = localStorage.getItem(COOKIE_KEY);
  } catch (e) {
    stored = null;
  }
  banner.hidden = !!stored;
  $$('[data-cookie-choice]', banner).forEach(b =>
    b.addEventListener('click', () => {
      try {
        localStorage.setItem(COOKIE_KEY, JSON.stringify({ choice: b.dataset.cookieChoice, at: new Date().toISOString() }));
      } catch (e) {
        /* stockage indisponible : on ferme quand même */
      }
      banner.hidden = true;
      document.dispatchEvent(new CustomEvent('dd:cookie-consent', { detail: b.dataset.cookieChoice }));
    })
  );
  $$('[data-cookie-settings]').forEach(b =>
    b.addEventListener('click', () => {
      banner.hidden = false;
      const first = $('[data-cookie-choice]', banner);
      if (first) first.focus();
    })
  );
}

/* ---------- Formulaires : focus sur le message d'état ou la première erreur ---------- */
function initForms() {
  $$('[data-site-form]').forEach(form => {
    const target = $('.site-alert', form) || $('[aria-invalid="true"]', form);
    if (target) {
      if (!target.hasAttribute('tabindex') && !/INPUT|SELECT|TEXTAREA/.test(target.tagName)) target.tabIndex = -1;
      target.focus({ preventScroll: false });
    }
    form.addEventListener('submit', () => {
      const btn = $('button[type="submit"]', form);
      if (btn) {
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
      }
    });
  });
}

/* ---------- Carrousel de l'accueil (auto ou manuel, pause au survol/focus) ---------- */
function initCarousel() {
  $$('[data-carousel]').forEach(box => {
    const tabs = $$('[data-carousel-tab]', box);
    const panels = $$('[data-carousel-panel]', box);
    const dots = $$('[data-carousel-dot]', box);
    const count = $('[data-carousel-count]', box);
    const autoBtn = $('[data-carousel-auto]', box);
    const manBtn = $('[data-carousel-manual]', box);
    const running = $('[data-carousel-running]', box);
    const paused = $('[data-carousel-paused]', box);
    const n = panels.length;
    if (!n) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let cur = 0;
    let auto = !reduce;
    let hold = false;

    function status() {
      if (autoBtn) setPressed(autoBtn, auto);
      if (manBtn) setPressed(manBtn, !auto);
      if (running) running.hidden = !(auto && !hold);
      if (paused) paused.hidden = !(auto && hold);
    }
    function go(i, focus) {
      cur = (i + n) % n;
      panels.forEach((p, k) => (p.hidden = k !== cur));
      tabs.forEach((t, k) => {
        t.setAttribute('aria-selected', k === cur ? 'true' : 'false');
        t.tabIndex = k === cur ? 0 : -1;
        applyStyle(t, k === cur ? t.dataset.stOn : t.dataset.stOff);
      });
      dots.forEach((d, k) => {
        const bar = d.firstElementChild;
        if (bar) applyStyle(bar, k === cur ? bar.dataset.stOn : bar.dataset.stOff);
        d.setAttribute('aria-current', k === cur ? 'true' : 'false');
      });
      if (count) count.textContent = `${cur + 1} / ${n}`;
      if (focus) tabs[cur]?.focus();
    }

    tabs.forEach((t, k) => {
      t.addEventListener('click', () => go(k));
      t.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') { e.preventDefault(); go(cur + 1, true); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); go(cur - 1, true); }
      });
    });
    dots.forEach((d, k) => d.addEventListener('click', () => go(k)));
    $('[data-carousel-prev]', box)?.addEventListener('click', () => go(cur - 1));
    $('[data-carousel-next]', box)?.addEventListener('click', () => go(cur + 1));
    autoBtn?.addEventListener('click', () => { auto = true; status(); });
    manBtn?.addEventListener('click', () => { auto = false; status(); });
    box.addEventListener('mouseenter', () => { hold = true; status(); });
    box.addEventListener('mouseleave', () => { hold = box.contains(document.activeElement); status(); });
    box.addEventListener('focusin', () => { hold = true; status(); });
    box.addEventListener('focusout', e => { if (!box.contains(e.relatedTarget)) { hold = false; status(); } });

    const every = parseInt(box.dataset.carouselInterval || '6500', 10);
    setInterval(() => { if (auto && !hold && !document.hidden) go(cur + 1); }, every);
    status();
  });
}

/* ---------- Carte des corridors (filtre service, région, point sélectionné) ---------- */
function initCorridorMap() {
  $$('[data-map]').forEach(box => {
    const nodes = $$('[data-map-node]', box);
    const arcs = $$('[data-map-arc]', box);
    const svcBtns = $$('[data-map-svc]', box);
    const regBtns = $$('[data-map-region]', box);
    const panels = $$('[data-map-region-panel]', box);
    const tip = $('[data-map-tip]', box);
    let svc = 'all';
    let region = (regBtns.find(b => b.getAttribute('aria-pressed') === 'true') || regBtns[0])?.dataset.mapRegion;
    let sel = box.dataset.mapStart;

    function render() {
      nodes.forEach(nd => {
        const vis = svc === 'all' || nd.dataset.svcs.split(' ').includes(svc);
        const hot = nd.dataset.region === region;
        const dot = $('[data-map-dot]', nd);
        if (dot) dot.style.opacity = vis ? '1' : '.25';
        const arc = arcs.find(a => a.dataset.mapArc === nd.dataset.mapNode);
        if (arc) {
          arc.setAttribute('stroke-opacity', !vis ? '0.06' : hot ? '1' : '0.42');
          arc.setAttribute('stroke-width', hot ? '1.8' : '1.1');
        }
      });
      svcBtns.forEach(b => setPressed(b, b.dataset.mapSvc === svc));
      regBtns.forEach(b => setPressed(b, b.dataset.mapRegion === region));
      panels.forEach(p => (p.hidden = p.dataset.mapRegionPanel !== region));
      const nd = nodes.find(x => x.dataset.mapNode === sel) || nodes[0];
      if (tip && nd) {
        tip.style.left = Math.min(Math.max(parseFloat(nd.dataset.x), 12), 82) + '%';
        tip.style.top = nd.dataset.y + '%';
        $('[data-map-tip-name]', tip).textContent = nd.dataset.name;
        $('[data-map-tip-role]', tip).textContent = `${nd.dataset.type} · ${nd.dataset.role}`;
        $('[data-map-tip-svcs]', tip).textContent = nd.dataset.svcs.toUpperCase().split(' ').join(' · ');
      }
    }

    nodes.forEach(nd => {
      nd.addEventListener('click', () => { sel = nd.dataset.mapNode; region = nd.dataset.region; render(); });
      nd.addEventListener('mouseenter', () => { sel = nd.dataset.mapNode; render(); });
      nd.addEventListener('focus', () => { sel = nd.dataset.mapNode; render(); });
    });
    svcBtns.forEach(b => b.addEventListener('click', () => { svc = b.dataset.mapSvc; render(); }));
    regBtns.forEach(b =>
      b.addEventListener('click', () => {
        region = b.dataset.mapRegion;
        const first = nodes.find(x => x.dataset.region === region);
        if (first) sel = first.dataset.mapNode;
        render();
      })
    );
    render();
  });
}

/* ---------- Choix exclusif (radios « Votre demande » de l'accueil) ---------- */
function initChoices() {
  $$('[data-choice]').forEach(group => {
    const opts = $$('[data-choice-opt]', group);
    const scope = group.closest('section') || document;
    const cta = $('[data-choice-cta]', scope);
    const label = $('[data-choice-label]', scope);
    function pick(o, focus) {
      opts.forEach(x => {
        const on = x === o;
        x.setAttribute('aria-checked', on ? 'true' : 'false');
        x.tabIndex = on ? 0 : -1;
        applyStyle(x, on ? x.dataset.stOn : x.dataset.stOff);
        const ring = $('[data-choice-ring]', x);
        if (ring) ring.style.borderColor = on ? '#0B4847' : '#d0d0d0';
        const dot = $('[data-choice-dot]', x);
        if (dot) dot.hidden = !on;
      });
      if (cta) cta.setAttribute('href', o.dataset.href);
      if (label) label.textContent = o.dataset.label;
      if (focus) o.focus();
    }
    opts.forEach((o, i) => {
      o.addEventListener('click', () => pick(o));
      o.addEventListener('keydown', e => {
        const d = e.key === 'ArrowDown' || e.key === 'ArrowRight' ? 1 : e.key === 'ArrowUp' || e.key === 'ArrowLeft' ? -1 : 0;
        if (d) { e.preventDefault(); pick(opts[(i + d + opts.length) % opts.length], true); }
      });
    });
  });
}

function init() {
  initMegaMenu();
  initMobileMenu();
  initDisclosures();
  initFilters();
  initTabs();
  initPrint();
  initLangSwitch();
  initCookies();
  initForms();
  initCarousel();
  initCorridorMap();
  initChoices();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
