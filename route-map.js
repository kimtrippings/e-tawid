(() => {
  const element = document.getElementById('routeMap');
  if (!element || !window.L) return;

  const ports = {
    anilao: { name: 'Anilao Port', coordinates: [13.76099, 120.92692] },
    talaga: { name: 'Talaga Port', coordinates: [13.73389, 120.93615] },
    tingloy: { name: 'Tingloy Ferry Terminal', coordinates: [13.66221, 120.87382] }
  };
  const map = L.map(element, { scrollWheelZoom: false });
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
  }).addTo(map);

  const originMarker = L.circleMarker(ports.anilao.coordinates, {
    radius: 9, color: '#fff', weight: 3, fillColor: '#1267b2', fillOpacity: 1
  }).addTo(map);
  const destinationMarker = L.circleMarker(ports.tingloy.coordinates, {
    radius: 9, color: '#fff', weight: 3, fillColor: '#12a3a1', fillOpacity: 1
  }).addTo(map);
  const crossing = L.polyline([ports.anilao.coordinates, ports.tingloy.coordinates], {
    color: '#1267b2', weight: 4, opacity: .85, dashArray: '9 9'
  }).addTo(map);

  originMarker.bindPopup('Anilao Port');
  destinationMarker.bindPopup('Tingloy Ferry Terminal');
  const summary = document.getElementById('routeMapSummary');
  const openLink = document.getElementById('routeMapOpen');
  const buttons = Array.from(document.querySelectorAll('[data-route-origin]'));
  const layout = document.querySelector('.route-map-layout');

  function showOrigin(key) {
    const origin = ports[key] ? key : 'anilao';
    const point = ports[origin];
    originMarker.setLatLng(point.coordinates).setPopupContent(point.name);
    crossing.setLatLngs([point.coordinates, ports.tingloy.coordinates]);
    summary.textContent = `${point.name} ↔ ${ports.tingloy.name}`;
    const [lat, lon] = point.coordinates;
    openLink.href = `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lon}#map=16/${lat}/${lon}`;
    buttons.forEach((button) => {
      const active = button.dataset.routeOrigin === origin;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    map.fitBounds([point.coordinates, ports.tingloy.coordinates], { padding: [36, 36], maxZoom: 14 });
  }

  buttons.forEach((button) => button.addEventListener('click', () => showOrigin(button.dataset.routeOrigin)));
  showOrigin(layout?.dataset.currentOrigin || 'anilao');

  const refreshVisibleMap = () => {
    if (window.location.hash !== '#routes') return;
    window.setTimeout(() => {
      map.invalidateSize({ pan: false });
      const selectedOrigin = buttons.find((button) => button.classList.contains('is-active'))?.dataset.routeOrigin;
      showOrigin(selectedOrigin || layout?.dataset.currentOrigin || 'anilao');
    }, 120);
  };
  window.addEventListener('hashchange', refreshVisibleMap);
  window.addEventListener('resize', refreshVisibleMap);
  refreshVisibleMap();
})();
