(() => {
  const form = document.querySelector('#routeSearchForm');
  const destination = document.querySelector('#routeDestination');
  const result = document.querySelector('#routeSearchResult');
  if (!form || !destination || !result) return;
  const routes = {
    tingloy: { code: 'anilao-tingloy', from: window.EtawidAnilaoOrigin || 'Anilao', to: 'Tingloy', note: 'To the island' },
    mainland: { code: 'tingloy-anilao', from: 'Tingloy', to: window.EtawidAnilaoOrigin || 'Anilao', note: 'Back to the mainland' }
  };
  form.addEventListener('submit', event => {
    event.preventDefault();
    const route = routes[destination.value];
    if (!route) return;
    const card = document.createElement('article');
    card.className = 'route-search-result-card';
    const eyebrow = document.createElement('span'); eyebrow.className = 'route-search-kicker'; eyebrow.textContent = 'SAILING AVAILABLE';
    const title = document.createElement('strong'); title.textContent = `${route.from} → ${route.to}`;
    const note = document.createElement('span'); note.textContent = route.note;
    const link = document.createElement('a'); link.className = 'primary-button'; link.href = `booking.php?route=${encodeURIComponent(route.code)}`; link.textContent = 'Book now →';
    card.append(eyebrow, title, note, link); result.replaceChildren(card); result.hidden = false;
  });
})();
