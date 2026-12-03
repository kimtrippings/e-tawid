// Add your supplied tutorial video path here, for example: 'assets/how-to-book.mp4'
const TUTORIAL_VIDEO_SRC = 'assets/tuts.mp4';
const routeNames = {
  'anilao-tingloy': { from: 'Anilao', to: 'Tingloy' },
  'tingloy-anilao': { from: 'Tingloy', to: 'Anilao' }
};

const bookingForm = document.querySelector('#bookingForm');
const dateInput = document.querySelector('#travelDate');
const departureSelect = document.querySelector('#departure');
const availabilityText = document.querySelector('#availabilityText');
const bookingModal = document.querySelector('#bookingModal');
const passengerModal = document.querySelector('#passengerModal');
const tutorialModal = document.querySelector('#tutorialModal');
const tutorialVideo = document.querySelector('#tutorialVideo');
const videoPlaceholder = document.querySelector('#videoPlaceholder');

// Demo departure times: replace these with the actual schedules when available.
const departures = {
  'anilao-tingloy': ['6:30 AM', '8:00 AM', '10:00 AM', '12:00 PM', '2:00 PM', '4:00 PM'],
  'tingloy-anilao': ['5:30 AM', '7:00 AM', '9:00 AM', '11:00 AM', '1:00 PM', '3:00 PM']
};

function localDateString(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

const today = new Date();
dateInput.min = localDateString(today);
dateInput.value = localDateString(today);

function selectedRoute() {
  return document.querySelector('input[name="route"]:checked').value;
}

function refreshDepartures() {
  const route = selectedRoute();
  const times = departures[route];
  departureSelect.innerHTML = times.map((time, index) => `<option value="${time}">${time}${index === 0 ? ' · First trip' : ''}${index === times.length - 1 ? ' · Last trip' : ''}</option>`).join('');
  document.querySelectorAll('.route-option').forEach(option => {
    option.classList.toggle('selected', option.querySelector('input').checked);
  });
  const chosenDate = new Date(`${dateInput.value}T00:00:00`);
  const isToday = localDateString(chosenDate) === localDateString(new Date());
  availabilityText.textContent = isToday ? 'Trips are available today' : `Trips are available on ${chosenDate.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}`;
}

document.querySelectorAll('input[name="route"]').forEach(input => input.addEventListener('change', refreshDepartures));
dateInput.addEventListener('change', refreshDepartures);
refreshDepartures();

bookingForm.addEventListener('submit', event => {
  event.preventDefault();
  if (!bookingForm.reportValidity()) return;
  const route = routeNames[selectedRoute()];
  const date = new Date(`${dateInput.value}T00:00:00`);
  const dateLabel = date.toLocaleDateString(undefined, { weekday: 'short', month: 'long', day: 'numeric', year: 'numeric' });
  const passengers = Number(document.querySelector('#passengers').value);
  document.querySelector('#tripSummary').innerHTML = [
    ['Route', `${route.from} → ${route.to}`],
    ['Travel date', dateLabel],
    ['Departure', departureSelect.value],
    ['Passengers', `${passengers} ${passengers === 1 ? 'passenger' : 'passengers'}`]
  ].map(([label, value]) => `<div class="summary-row"><span>${label}</span><strong>${value}</strong></div>`).join('');
  bookingModal.showModal();
});

document.querySelector('#editTrip').addEventListener('click', () => bookingModal.close());
document.querySelector('#continueBooking').addEventListener('click', () => {
  bookingModal.close();
  passengerModal.showModal();
});

document.querySelector('#passengerForm').addEventListener('submit', event => {
  event.preventDefault();
  if (!event.currentTarget.reportValidity()) return;
  // The public booking UI is ready. Connect the eventual booking service here to save requests.
  const status = document.querySelector('#passengerStatus');
  status.textContent = 'Your details are ready. Connect the E-tawid booking service to send this request to the port team.';
  status.hidden = false;
});

function openTutorial(event) {
  if (event) event.preventDefault();
  tutorialModal.showModal();
  if (TUTORIAL_VIDEO_SRC) {
    if (tutorialVideo.src !== new URL(TUTORIAL_VIDEO_SRC, document.baseURI).href) tutorialVideo.src = TUTORIAL_VIDEO_SRC;
    tutorialVideo.hidden = false;
    videoPlaceholder.hidden = true;
  }
}

['openTutorialTop', 'openTutorialStrip', 'openTutorialBottom'].forEach(id => document.querySelector(`#${id}`).addEventListener('click', openTutorial));
document.querySelector('#tutorialBook').addEventListener('click', () => {
  tutorialModal.close();
  document.querySelector('#booking-title').scrollIntoView({ behavior: 'smooth', block: 'center' });
  setTimeout(() => dateInput.focus(), 350);
});
tutorialModal.addEventListener('close', () => { if (!tutorialVideo.hidden) tutorialVideo.pause(); });
