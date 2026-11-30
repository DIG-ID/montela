// =============================================================================
// Critical entry — loaded on every page and safe to exclude from WP Rocket's
// "Delay JavaScript execution". Keep it small and library-free: only what the
// site needs to work before any user interaction (navigation, mega menu,
// sticky header, sticky CTA, accessibility helpers).
//
// Non-essential features live in their own entries so WP Rocket can delay
// them (see vite.config.mjs and montela_enqueue_module() in inc/enqueue.php):
//   - assets/js/animations.js       GSAP, ScrollTrigger, Lenis
//   - assets/js/modules/swiper.js   sliders
//   - assets/js/modules/fancybox.js lightbox
//   - assets/js/modules/isotope.js  filterable grids
// =============================================================================

// =============================================================================
// Utilities
// =============================================================================
// import { debounce, isTouchDevice } from './utils/helpers.js';

// =============================================================================
// Mega menu
// =============================================================================
// The header toggle opens #mega-menu (template-parts/mega-menu.php) by
// putting `.is-menu-open` on <body>; the CSS does the rest. While open:
// - the page behind is `inert` and does not scroll (until the close
//   animation ends). Lenis lives in the delayed animations.js, so it is told
//   through the `montela:menu` event;
// - an item with children swaps the grid for its sub-menu view, "Back"
//   swaps it back;
// - Esc steps back out of a sub-menu first, then closes the menu;
// - hovering or focusing an item with `data-menu-image` crossfades the photo
//   to the image with the same attachment ID (desktop only — the photo is
//   hidden below), once it has rested there for 250ms. Leaving the items,
//   and closing, goes back to the default image (`data-menu-default`,
//   Theme Settings).
function initMegaMenu() {
  const toggle = document.querySelector('.header-main__toggle');
  if (!toggle) {
    return;
  }

  const menu = document.getElementById('mega-menu');
  const nav = menu ? menu.querySelector('.mega-menu__nav') : null;
  const header = document.getElementById('header-main');
  const background = document.querySelectorAll('#main-content, .footer-main, .sticky-cta');

  const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';
  const openSub = () => (nav ? nav.querySelector('.mega-menu__sub.is-open') : null);

  // Photo per item. The new image fades in on top of the old one, which
  // only disappears once covered (_mega-menu.sass).
  const images = menu ? [...menu.querySelectorAll('.mega-menu__img[data-menu-image]')] : [];
  const defaultImage = menu?.querySelector('.mega-menu__media')?.dataset.menuDefault;
  const showImage = (id) => {
    const next = images.find((img) => img.dataset.menuImage === id);
    if (!next || next.classList.contains('is-active')) {
      return;
    }
    images.forEach((img) => img.classList.toggle('is-active', img === next));
  };

  // Shows the sub-menu of `button`, or the grid again when it is null. The
  // view on screen leaves first (.is-leaving, 250ms "out" animation in
  // _mega-menu.sass), then the views are swapped and the new one comes in.
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let switching = false;

  const showSub = (button) => {
    if (switching) {
      return;
    }
    const leaving = openSub() || nav.querySelector('.mega-menu__grid');
    switching = true;
    leaving.classList.add('is-leaving');
    setTimeout(() => {
      leaving.classList.remove('is-leaving');
      switching = false;
      swapView(button);
    }, reduceMotion.matches ? 0 : 250);
  };

  const swapView = (button) => {
    const current = openSub();
    if (current) {
      current.classList.remove('is-open');
      const opener = nav.querySelector(`[aria-controls="${current.id}"]`);
      opener.setAttribute('aria-expanded', 'false');
      if (!button) {
        nav.classList.remove('is-sub');
        nav.classList.add('is-back');
        opener.focus();
      }
    }

    if (button) {
      const sub = document.getElementById(button.getAttribute('aria-controls'));
      button.setAttribute('aria-expanded', 'true');
      nav.classList.remove('is-back');
      nav.classList.add('is-sub');
      sub.classList.add('is-open');
      sub.querySelector('a').focus();
    }
  };

  // Page scroll lock. Hiding the scrollbar would widen the page and shift
  // everything mid-animation, so its width is put back as padding on <html>
  // and as --scroll-lock-gap for the fixed header (_header.sass). Zero with
  // overlay scrollbars (macOS default).
  const lockScroll = (lock) => {
    const root = document.documentElement;
    const gap = lock ? window.innerWidth - root.clientWidth : 0;
    root.style.overflow = lock ? 'hidden' : '';
    root.style.paddingRight = gap ? `${gap}px` : '';
    root.style.setProperty('--scroll-lock-gap', `${gap}px`);
    document.dispatchEvent(new CustomEvent('montela:menu', { detail: { open: lock } }));
  };

  // Closing lasts until the curtain is up (900ms, _mega-menu.sass). Until
  // then the page stays locked and the header fixed (`.is-menu-closing`),
  // or the scrollbar and the header would jump in mid-animation.
  let closing = null;

  const setOpen = (open) => {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
    background.forEach((el) => {
      el.inert = open;
    });

    clearTimeout(closing);
    if (open) {
      if (!document.body.classList.contains('is-menu-closing')) {
        // The header turns from absolute to fixed: pin it where it is on
        // screen, or it jumps by however far the page was scrolled. Scrolled
        // out of view, it takes its normal top (the CSS one) instead.
        const rect = header.getBoundingClientRect();
        header.style.top = rect.bottom > 0 ? `${rect.top}px` : '';
        lockScroll(true);
      }
      document.body.classList.remove('is-menu-closing');
      document.body.classList.add('is-menu-open');
      // After the panel turns visible (visibility is transitioned).
      setTimeout(() => menu?.querySelector('.mega-menu__item')?.focus(), 50);
      return;
    }

    document.body.classList.remove('is-menu-open');
    document.body.classList.add('is-menu-closing');
    closing = setTimeout(() => {
      document.body.classList.remove('is-menu-closing');
      header.style.top = '';
      lockScroll(false);
      // Back to the default photo, while the panel is invisible.
      showImage(defaultImage);
      // Back to the grid for the next opening.
      if (nav && openSub()) {
        openSub().classList.remove('is-open');
        nav.classList.remove('is-sub', 'is-back');
        nav.querySelectorAll('.mega-menu__grid [aria-expanded]').forEach((el) => el.setAttribute('aria-expanded', 'false'));
      }
    }, 900);
  };

  toggle.addEventListener('click', () => {
    setOpen(!isOpen());
  });

  if (nav) {
    nav.addEventListener('click', (event) => {
      const opener = event.target.closest('.mega-menu__grid [aria-controls]');
      if (opener) {
        showSub(opener);
      } else if (event.target.closest('.mega-menu__back')) {
        showSub(null);
      }
    });

    if (images.length > 1) {
      // Hover intent: an image only changes once the pointer (or focus) has
      // rested on an item for HOVER_DELAY, so sweeping across the boxes does
      // not flick through every photo. Leaving the items queues the default
      // the same way (and crossing the gap between two boxes cancels it).
      // The latest request wins; one for the image already queued keeps its
      // timer, so moving within an item does not restart it.
      const HOVER_DELAY = 250;
      let pending = null;
      let pendingId = null;

      const queueImage = (id) => {
        if (id === pendingId) {
          return;
        }
        clearTimeout(pending);
        pendingId = id;
        pending = setTimeout(() => {
          pendingId = null;
          showImage(id);
        }, HOVER_DELAY);
      };

      const onItem = (event) => {
        const item = event.target.closest('[data-menu-image]');
        if (item) {
          queueImage(item.dataset.menuImage);
        }
      };

      const offItem = (event) => {
        const to = event.relatedTarget instanceof Element ? event.relatedTarget.closest('[data-menu-image]') : null;
        if (!event.target.closest('[data-menu-image]') || (to && nav.contains(to))) {
          return;
        }
        queueImage(defaultImage);
      };

      nav.addEventListener('pointerover', onItem);
      nav.addEventListener('focusin', onItem);
      nav.addEventListener('pointerout', offItem);
      nav.addEventListener('focusout', offItem);
    }
  }

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || event.defaultPrevented || !isOpen()) {
      return;
    }
    if (openSub()) {
      showSub(null);
    } else {
      setOpen(false);
      toggle.focus();
    }
  });
}

// =============================================================================
// Header language switcher
// =============================================================================
// The box with the current language opens the list of the others. Closes on
// a second click, a click outside or Esc.
function initLangSwitcher() {
  const switcher = document.querySelector('.header-main__lang-switcher');
  if (!switcher) {
    return;
  }

  const button = switcher.querySelector('button');
  const list = switcher.querySelector('.header-main__langs');

  // A class, not the hidden attribute: hidden would cut the staircase
  // animation in _header.sass.
  const isOpen = () => list.classList.contains('is-open');

  const setOpen = (open) => {
    button.setAttribute('aria-expanded', String(open));
    list.classList.toggle('is-open', open);
  };

  button.addEventListener('click', () => {
    setOpen(!isOpen());
  });

  document.addEventListener('click', (event) => {
    if (isOpen() && !switcher.contains(event.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && isOpen()) {
      // Handled: the mega menu's Esc listener leaves it alone.
      event.preventDefault();
      setOpen(false);
      button.focus();
    }
  });
}

// =============================================================================
// Sticky CTA
// =============================================================================
// The corner button (template-parts/sticky-cta.php) opens and closes the
// card above it with `.is-open`. Also closes on Esc and on a click outside.
// While the footer is on screen the whole thing hides (`.is-hidden`) and
// closes, so it never covers the footer's links.
//
// "Open on arrival" (Theme Settings, data-open-on-load): the card starts open
// when the visitor arrives from outside the site (search, a link, the address
// typed) or reloads the page — not when moving from one page of the site to
// another — and closes when the visitor scrolls. It opens after the toggle's
// page-intro entrance (_page-intro.sass), so the card never shows before its
// button. Once the visitor uses the toggle, scrolling no longer closes it.
const STICKY_CTA_SCROLL_CLOSE = 200; // px of scroll that close the card (40 until 1.64.3)

function initStickyCta() {
  const cta = document.querySelector('[data-sticky-cta]');
  if (!cta) {
    return;
  }

  const toggle = cta.querySelector('.sticky-cta__toggle');
  const panel = cta.querySelector('.sticky-cta__panel');

  const isOpen = () => cta.classList.contains('is-open');

  const setOpen = (open) => {
    cta.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
    // Closed, the card's link stays out of the tab order.
    panel.inert = !open;
  };

  setOpen(false);

  toggle.addEventListener('click', () => {
    setOpen(!isOpen());
  });

  document.addEventListener('click', (event) => {
    if (isOpen() && !cta.contains(event.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !event.defaultPrevented && isOpen()) {
      // Handled: the mega menu's Esc listener leaves it alone.
      event.preventDefault();
      setOpen(false);
      toggle.focus();
    }
  });

  const footer = document.querySelector('.footer-main');
  if (footer && 'IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
      cta.classList.toggle('is-hidden', entry.isIntersecting);
      if (entry.isIntersecting) {
        setOpen(false);
      }
    }).observe(footer);
  }

  if ('openOnLoad' in cta.dataset) {
    openStickyCtaOnArrival(cta, toggle, setOpen, isOpen);
  }
}

// Reload, or a referrer from another site (or none). www and bare domain count
// as the same site.
function isStickyCtaArrival() {
  const navigation = performance.getEntriesByType?.('navigation')[0];
  if (navigation && navigation.type === 'reload') {
    return true;
  }

  const bareHost = (host) => host.replace(/^www\./, '');
  try {
    return bareHost(new URL(document.referrer).hostname) !== bareHost(window.location.hostname);
  } catch (e) {
    // No referrer (address typed, bookmark, referrer stripped): an arrival.
    return true;
  }
}

function openStickyCtaOnArrival(cta, toggle, setOpen, isOpen) {
  if (!isStickyCtaArrival()) {
    return;
  }

  const startY = window.scrollY;
  let active = true;

  const stop = () => {
    active = false;
    window.removeEventListener('scroll', onScroll);
    toggle.removeEventListener('click', stop);
  };

  function onScroll() {
    if (Math.abs(window.scrollY - startY) > STICKY_CTA_SCROLL_CLOSE) {
      const wasOpen = isOpen();
      stop();
      if (wasOpen) {
        setOpen(false);
      }
    }
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  // The visitor took over: their choice stands.
  toggle.addEventListener('click', stop);

  // Scrolled away before the entrance ended: stays closed.
  const entrance = typeof toggle.getAnimations === 'function' ? toggle.getAnimations() : [];
  Promise.all(entrance.map((animation) => animation.finished))
    .catch(() => {})
    .then(() => {
      // Not while the footer is on screen (short pages): the CTA is hidden.
      if (active && !cta.classList.contains('is-hidden')) {
        setOpen(true);
      }
    });
}

// =============================================================================
// Sticky header
// =============================================================================
// From the first scroll down, the header is fixed at the top as a compact
// sage bar (`.is-header-stuck` on <body>, _header.sass). Scrolling back up,
// the bar folds up (`.is-header-leaving`, LEAVE ms) and the normal header
// drops back in (`.is-header-returning`), a little before the top (RELEASE
// px), so the smooth scroll's slow glide into 0 does not delay it. While the mega menu locks the page, the
// state does not change.
function initStickyHeader() {
  const header = document.getElementById('header-main');
  if (!header) {
    return;
  }

  const RELEASE = 50;
  const LEAVE = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300;
  const body = document.body;
  let lastY = window.scrollY;
  let ticking = false;
  let leaving = null;

  const setStuck = (stuck) => {
    if (stuck) {
      clearTimeout(leaving);
      leaving = null;
      body.classList.remove('is-header-leaving', 'is-header-returning');
      body.classList.add('is-header-stuck');
    } else if (body.classList.contains('is-header-stuck') && !leaving) {
      body.classList.add('is-header-leaving');
      leaving = setTimeout(() => {
        leaving = null;
        body.classList.remove('is-header-stuck', 'is-header-leaving');
        body.classList.add('is-header-returning');
      }, LEAVE);
    }
  };

  const update = () => {
    ticking = false;
    if (body.classList.contains('is-menu-open') || body.classList.contains('is-menu-closing')) {
      return;
    }
    const y = window.scrollY;
    let stuck = body.classList.contains('is-header-stuck') && !leaving;
    if (y <= 0) {
      stuck = false;
    } else if (y > RELEASE) {
      stuck = true;
    } else if (y > lastY) {
      stuck = true;
    } else if (y < lastY) {
      stuck = false;
    }
    lastY = y;
    setStuck(stuck);
  };

  const onScroll = () => {
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(update);
    }
  };

  header.addEventListener('animationend', (event) => {
    if (event.animationName === 'header-drop') {
      body.classList.remove('is-header-returning');
    }
  });

  window.addEventListener('scroll', onScroll, { passive: true });
  update();
}

// =============================================================================
// DOM ready
// =============================================================================
document.addEventListener('DOMContentLoaded', () => {
  // Language switcher and sticky CTA first: their Esc listeners must run
  // before the menu's.
  initLangSwitcher();
  initStickyCta();
  initMegaMenu();
  initStickyHeader();
});
