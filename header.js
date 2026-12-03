(() => {
  if (!document.querySelector('script[data-live-sync]')) {
    const liveSyncScript = document.createElement('script');
    liveSyncScript.src = 'live-sync.js?v=1';
    liveSyncScript.dataset.liveSync = 'true';
    document.head.append(liveSyncScript);
  }

  const navLinks = [...document.querySelectorAll('.topbar .nav-links a, .topbar .mobile-nav nav a')];
  if (navLinks.length) {
    const sameDestination = (first, second) => {
      const a = new URL(first.href, window.location.href);
      const b = new URL(second.href, window.location.href);
      return a.pathname === b.pathname && a.hash === b.hash;
    };
    const setActive = selected => {
      navLinks.forEach(link => {
        const active = selected ? sameDestination(link, selected) : false;
        link.classList.toggle('is-active', active);
        if (active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
      });
    };
    const syncActive = () => {
      const selected = navLinks.find(link => {
        const url = new URL(link.href, window.location.href);
        return url.pathname === window.location.pathname && url.hash === window.location.hash;
      });
      setActive(selected || null);
    };

    document.querySelectorAll('.topbar .nav-links a, .topbar .mobile-nav nav a').forEach(link => {
      link.addEventListener('click', () => setActive(link));
    });
    window.addEventListener('hashchange', syncActive);
    window.addEventListener('popstate', syncActive);
    syncActive();
  }

  const profileMenus = document.querySelectorAll('.profile-menu');
  profileMenus.forEach(menu => {
    document.addEventListener('click', event => {
      if (!menu.contains(event.target)) menu.open = false;
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') menu.open = false;
    });
  });

  const dialog = document.querySelector('#logoutDialog');
  if (!dialog) return;

  document.querySelectorAll('[data-open-logout]').forEach(button => {
    button.addEventListener('click', () => {
      document.querySelectorAll('.profile-menu').forEach(menu => { menu.open = false; });
      dialog.showModal();
    });
  });

  dialog.querySelector('[data-close-logout]')?.addEventListener('click', () => dialog.close());
  dialog.querySelector('[data-confirm-logout]')?.addEventListener('click', () => {
    document.querySelector('#logoutForm')?.requestSubmit();
  });
})();
