(() => {
  const pageData = document.body?.dataset;
  if (pageData?.etawidTravelerForm) {
    try {
      window.EtawidTravelerForm = JSON.parse(pageData.etawidTravelerForm);
      window.EtawidRoutes = JSON.parse(pageData.etawidRoutes || '{}');
      window.EtawidVessels = JSON.parse(pageData.etawidVessels || '{}');
      window.EtawidAnilaoOrigin = JSON.parse(pageData.etawidAnilaoOrigin || '"Anilao"');
      window.EtawidServerNow = Number(pageData.etawidServerNow);
    } catch (error) {
      console.error('Could not read E-tawid page data.', error);
    }
  }
  const form = document.querySelector('#bookingForm');
  const bookingCard = document.querySelector('#booking-card');
  const bookingRoll = document.querySelector('#bookingRoll');
  const bookingRollTrigger = document.querySelector('#bookingRollTrigger');
  const setBookingPanelOpen = shouldOpen => {
    if (!bookingCard || !bookingRoll || !bookingRollTrigger) return;
    bookingCard.classList.toggle('is-open', shouldOpen);
    bookingRollTrigger.setAttribute('aria-expanded', String(shouldOpen));
    bookingRoll.setAttribute('aria-hidden', String(!shouldOpen));
    bookingRoll.toggleAttribute('inert', !shouldOpen);
  };
  bookingRollTrigger?.addEventListener('click', () => {
    setBookingPanelOpen(!bookingCard.classList.contains('is-open'));
  });
  document.querySelectorAll('[data-open-booking]').forEach(link => link.addEventListener('click', event => {
    event.preventDefault();
    setBookingPanelOpen(true);
    bookingCard?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    bookingRollTrigger?.focus({ preventScroll: true });
  }));
  const hero = document.querySelector('.landing-page .hero');
  if (hero && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    let heroFadeFrame = 0;
    const updateHeroFade = () => {
      heroFadeFrame = 0;
      const fadeDistance = Math.max(hero.offsetHeight, 1);
      const progress = Math.min(Math.max(window.scrollY / fadeDistance, 0), 1);
      hero.style.setProperty('--hero-scroll-opacity', String(1 - progress));
    };
    const scheduleHeroFade = () => {
      if (!heroFadeFrame) heroFadeFrame = window.requestAnimationFrame(updateHeroFade);
    };
    window.addEventListener('scroll', scheduleHeroFade, { passive: true });
    window.addEventListener('resize', scheduleHeroFade);
    updateHeroFade();
  }
  const revealItems = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('has-reveal');
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.12 });
    revealItems.forEach(item => revealObserver.observe(item));
  }
  const routeGallery = document.querySelector('[data-accordion-gallery]');
  const activateGalleryPanel = panel => {
    if (!routeGallery || !panel) return;
    routeGallery.querySelectorAll('[data-gallery-panel]').forEach(item => {
      const active = item === panel;
      item.classList.toggle('is-active', active);
      const toggle = item.querySelector('.gallery-toggle');
      const content = item.querySelector('.gallery-content');
      toggle.setAttribute('aria-expanded', String(active));
      content.setAttribute('aria-hidden', String(!active));
      content.toggleAttribute('inert', !active);
    });
  };
  routeGallery?.querySelectorAll('[data-gallery-panel]').forEach(panel => {
    panel.addEventListener('pointerenter', () => activateGalleryPanel(panel));
    panel.querySelector('.gallery-toggle')?.addEventListener('focus', () => activateGalleryPanel(panel));
    panel.querySelector('.gallery-toggle')?.addEventListener('click', () => activateGalleryPanel(panel));
  });
  document.querySelectorAll('.cancellation-request-form').forEach(requestForm => {
    const reasons = [...requestForm.querySelectorAll('input[name="cancellation_reasons[]"]')];
    requestForm.addEventListener('submit', event => {
      if (reasons.some(reason => reason.checked)) return;
      event.preventDefault();
      reasons[0]?.setCustomValidity('Select at least one reason.');
      reasons[0]?.reportValidity();
    });
    reasons.forEach(reason => reason.addEventListener('change', () => {
      reasons[0]?.setCustomValidity('');
    }));
  });
  const tripStep = document.querySelector('#tripStep');
  const passengerStep = document.querySelector('#passengerStep');
  const dateInput = document.querySelector('#travelDate');
  const returnDateInput = document.querySelector('#returnDate');
  const returnDeparture = document.querySelector('#returnDeparture');
  const returnVessel = document.querySelector('#returnVessel');
  const returnTripFields = document.querySelector('#returnTripFields');
  const returnAvailability = document.querySelector('#returnAvailability');
  const departure = document.querySelector('#departure');
  const vesselSelect = document.querySelector('#vessel');
  const availability = document.querySelector('#availabilityText');
  const schedules = Object.keys(window.EtawidRoutes || {}).length ? window.EtawidRoutes : {
    'anilao-tingloy': ['7:00 AM', '9:00 AM', '11:00 AM', '1:00 PM', '3:00 PM', '5:00 PM'],
    'tingloy-anilao': ['6:00 AM', '8:00 AM', '10:00 AM', '12:00 PM', '1:30 PM', '4:00 PM']
  };
  const serverClockOffset = Number.isFinite(window.EtawidServerNow)
    ? window.EtawidServerNow * 1000 - Date.now()
    : 0;
  const currentServerTime = () => Date.now() + serverClockOffset;
  const departureTimestamp = (dateValue, timeLabel) => {
    const dateMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateValue);
    const timeMatch = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i.exec(timeLabel);
    if (!dateMatch || !timeMatch) return Number.NaN;
    let hour = Number(timeMatch[1]) % 12;
    if (timeMatch[3].toUpperCase() === 'PM') hour += 12;
    return Date.UTC(Number(dateMatch[1]), Number(dateMatch[2]) - 1, Number(dateMatch[3]), hour, Number(timeMatch[2])) - 8 * 60 * 60 * 1000;
  };
  const updateDepartureOptions = (select, times, dateValue, earliestDeparture = 0) => {
    const currentValue = select.value;
    const threshold = Math.max(currentServerTime(), earliestDeparture);
    const futureTimes = times.filter(time => departureTimestamp(dateValue, time) > threshold);
    const options = times.map((time, index) => {
      const option = document.createElement('option');
      const available = departureTimestamp(dateValue, time) > threshold;
      option.value = time;
      option.disabled = !available;
      option.textContent = `${time}${index === 0 ? ' · First trip' : ''}${index === times.length - 1 ? ' · Last trip' : ''}${available ? '' : ' · Unavailable'}`;
      return option;
    });
    if (!futureTimes.length) {
      const option = document.createElement('option');
      option.value = '';
      option.textContent = 'No departures available — try another day';
      options.unshift(option);
    }
    select.replaceChildren(...options);
    select.disabled = !futureTimes.length;
    select.value = futureTimes.length
      ? (futureTimes.includes(currentValue) ? currentValue : futureTimes[0])
      : '';
    return futureTimes.length > 0;
  };
  const vesselsBySchedule = window.EtawidScheduleVessels || {};
  const assignedVessel = (route, time) => (vesselsBySchedule[route] || {})[time] || '';
  const setScheduledVessel = (select, route, time) => {
    const vesselName = assignedVessel(route, time);
    select.replaceChildren();
    if (vesselName) {
      const option = document.createElement('option');
      option.value = vesselName;
      option.textContent = vesselName;
      select.append(option);
    }
    select.disabled = !vesselName;
    select.value = vesselName;
  };

  const anilaoOrigin = window.EtawidAnilaoOrigin || 'Anilao';
  const routeLabels = {
    'anilao-tingloy': [anilaoOrigin, 'Tingloy'],
    'tingloy-anilao': ['Tingloy', anilaoOrigin]
  };
  const travelerRows = document.querySelector('#travelerRows');
  const passengerCount = document.querySelector('#passengers');
  const travelerLabels = { regular: 'Regular', student: 'Student', senior_citizen: 'Senior Citizen', children: 'Children' };
  const classificationForAge = age => {
    if (age >= 2 && age <= 7) return 'children';
    if (age >= 8 && age <= 21) return 'student';
    if (age >= 22 && age <= 59) return 'regular';
    if (age >= 60 && age <= 120) return 'senior_citizen';
    return '';
  };
  let travelerData = window.EtawidTravelerForm || { names: [], ages: [] };
  function renderTravelers() {
    if (!travelerRows || !passengerCount) return;
    const oldNames = [...travelerRows.querySelectorAll('[name="traveler_names[]"]')].map(input => input.value);
    const oldAges = [...travelerRows.querySelectorAll('[name="traveler_ages[]"]')].map(input => input.value);
    const count = Number(passengerCount.value);
    const useDropdowns = count === 6;
    travelerRows.replaceChildren();
    document.querySelector('#travelerCount').textContent = `${count} ${count === 1 ? 'ticket' : 'tickets'}`;
    for (let i = 0; i < count; i++) {
      const card = document.createElement(useDropdowns ? 'details' : 'div');
      card.className = useDropdowns ? 'traveler-dropdown' : 'traveler-row';
      if (useDropdowns && i === 0) card.open = true;
      let summary = null;
      let fields = card;
      if (useDropdowns) {
        summary = document.createElement('summary');
        summary.className = 'traveler-dropdown-summary';
        fields = document.createElement('div');
        fields.className = 'traveler-row traveler-dropdown-fields';
        card.append(summary, fields);
      }
      const heading = document.createElement('div'); heading.className = 'traveler-row-title'; heading.textContent = i === 0 ? 'Passenger 1 · Booking contact' : `Passenger ${i + 1}`;
      const nameLabel = document.createElement('label'); nameLabel.className = 'field';
      const nameCaption = document.createElement('span'); nameCaption.textContent = 'PASSENGER NAME';
      const nameWrap = document.createElement('span'); nameWrap.className = 'input-wrap';
      const name = document.createElement('input'); name.name = 'traveler_names[]'; name.maxLength = 100; name.required = true; name.autocomplete = 'off'; name.placeholder = 'Example: Maria Santos';
      name.value = oldNames[i] ?? travelerData.names?.[i] ?? (i === 0 ? form.querySelector('[name="full_name"]')?.value : '') ?? '';
      nameWrap.append(name); nameLabel.append(nameCaption, nameWrap);
      if (useDropdowns) name.addEventListener('invalid', () => { card.open = true; });
      const classLabel = document.createElement('label'); classLabel.className = 'field';
      const classCaption = document.createElement('span'); classCaption.textContent = 'CLASSIFICATION';
      const classWrap = document.createElement('span'); classWrap.className = 'input-wrap';
      const classification = document.createElement('input'); classification.type = 'text'; classification.readOnly = true; classification.placeholder = 'Set automatically from age'; classification.setAttribute('aria-live', 'polite');
      classWrap.append(classification); classLabel.append(classCaption, classWrap);
      const ageLabel = document.createElement('label'); ageLabel.className = 'field';
      const ageCaption = document.createElement('span'); ageCaption.textContent = 'AGE';
      const ageWrap = document.createElement('span'); ageWrap.className = 'input-wrap';
      const age = document.createElement('input'); age.name = 'traveler_ages[]'; age.type = 'number'; age.min = '2'; age.max = '120'; age.step = '1'; age.required = true; age.inputMode = 'numeric'; age.placeholder = 'Example: 10';
      age.value = oldAges[i] ?? travelerData.ages?.[i] ?? '';
      ageWrap.append(age); ageLabel.append(ageCaption, ageWrap);
      if (useDropdowns) age.addEventListener('invalid', () => { card.open = true; });
      fields.append(heading, nameLabel, ageLabel, classLabel); travelerRows.append(card);
      const syncSummary = () => { if (summary) summary.textContent = `Passenger ${i + 1} · ${name.value.trim() || 'Add name'} · ${classification.value || 'Enter age'}`; };
      const applyAgeClassification = () => {
        const parsedAge = age.value === '' ? Number.NaN : Number(age.value);
        classification.value = age.value === ''
          ? ''
          : Number.isInteger(parsedAge)
            ? travelerLabels[classificationForAge(parsedAge)] || 'Age must be 2–120'
            : 'Age must be 2–120';
        syncSummary();
      };
      applyAgeClassification();
      name.addEventListener('input', syncSummary);
      age.addEventListener('input', applyAgeClassification);
      syncSummary();
      if (i === 0) name.addEventListener('input', () => { const lead = form.querySelector('[name="full_name"]'); if (lead) lead.value = name.value; });
    }
    travelerData = { names: [], ages: [] };
  }
  function formatTravelerRows() {
    if (!travelerRows) return;
    travelerRows.querySelectorAll('.traveler-row').forEach((row, index) => {
      const nameLabel = [...row.querySelectorAll(':scope > .field')].find(label => label.querySelector('[name="traveler_names[]"]'));
      const name = nameLabel?.querySelector('[name="traveler_names[]"]');
      const ageLabel = [...row.querySelectorAll(':scope > .field')].find(label => label.querySelector('[name="traveler_ages[]"]'));
      if (!name || !nameLabel || !ageLabel || name.dataset.splitName === 'true') return;
      name.dataset.splitName = 'true';
      const [firstValue = '', ...lastParts] = name.value.trim().split(/\s+/);
      const lastValue = lastParts.join(' ');
      const makeNameInput = (caption, cls, value, placeholder) => {
        const label = document.createElement('label');
        label.className = 'field traveler-name-part';
        const title = document.createElement('span');
        title.textContent = caption;
        const wrap = document.createElement('span');
        wrap.className = 'input-wrap';
        const input = document.createElement('input');
        input.className = cls;
        input.value = value;
        input.placeholder = placeholder;
        input.autocomplete = 'off';
        input.required = true;
        input.maxLength = 50;
        wrap.append(input);
        label.append(title, wrap);
        return { label, input };
      };
      const first = makeNameInput('FIRST NAME', 'traveler-first-name', firstValue, 'First name');
      const last = makeNameInput('LAST NAME', 'traveler-last-name', lastValue, 'Last name');
      const synchronizeName = () => {
        name.value = `${first.input.value.trim()} ${last.input.value.trim()}`.trim();
        name.dispatchEvent(new Event('input', { bubbles: true }));
      };
      first.input.addEventListener('input', synchronizeName);
      last.input.addEventListener('input', synchronizeName);
      name.type = 'hidden';
      name.required = false;
      nameLabel.replaceWith(first.label, last.label);
      row.append(name);

      const classificationLabel = [...row.querySelectorAll(':scope > .field')].find(label => label.querySelector('input[readonly]'));
      const classification = classificationLabel?.querySelector('input');
      if (classificationLabel && classification) {
        const typeDisplay = document.createElement('div');
        typeDisplay.className = 'field passenger-type-display';
        typeDisplay.innerHTML = '<span>PASSENGER TYPE · SET FROM AGE</span><div class="passenger-type-pills"><span data-type="regular">Adult</span><span data-type="children">Child</span><span data-type="student">Student</span><span data-type="senior_citizen">Senior</span></div>';
        const updateType = () => typeDisplay.querySelectorAll('[data-type]').forEach(pill => {
          const matches = (pill.dataset.type === 'regular' && classification.value === 'Regular')
            || (pill.dataset.type === 'children' && classification.value === 'Children')
            || (pill.dataset.type === 'student' && classification.value === 'Student')
            || (pill.dataset.type === 'senior_citizen' && classification.value === 'Senior Citizen');
          pill.classList.toggle('is-active', matches);
          pill.setAttribute('aria-current', matches ? 'true' : 'false');
        });
        ageLabel.querySelector('input')?.addEventListener('input', updateType);
        updateType();
        classificationLabel.replaceWith(typeDisplay);
      }
      const heading = row.querySelector('.traveler-row-title');
      if (heading) heading.textContent = index === 0 ? 'Passenger 1 · Main booking contact' : `Passenger ${index + 1}`;
    });
  }
  let availabilityRequest = 0;
  async function refreshSeatAvailability() {
    if (!form) return;
    const output = document.querySelector('#seatAvailability');
    const continueButton = document.querySelector('#continueTrip');
    if (!output) return;
    const requestId = ++availabilityRequest;
    const route = form.querySelector('input[name="route"]:checked').value;
    const isRoundTrip = form.querySelector('input[name="trip_type"]:checked').value === 'round_trip';
    const outboundHasTime = departure.value !== '' && departureTimestamp(dateInput.value, departure.value) > currentServerTime();
    const returnHasTime = !isRoundTrip || (returnDeparture.value !== '' && departureTimestamp(returnDateInput.value, returnDeparture.value) > currentServerTime());
    if (!outboundHasTime || !returnHasTime) {
      output.textContent = 'No departures available';
      availability.textContent = !outboundHasTime
        ? 'This sailing has already departed. Choose a later departure or try tomorrow.'
        : 'The return sailing has already departed. Choose a later return time or another day.';
      if (continueButton) continueButton.disabled = true;
      if (returnAvailability && isRoundTrip) returnAvailability.textContent = 'Choose a future return departure.';
      return;
    }
    const oppositeRoute = route === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
    const outbound = new URLSearchParams({ route, date: dateInput.value, departure: departure.value, vessel: vesselSelect.value, passengers: passengerCount.value });
    const requests = [fetch(`availability.php?${outbound}`, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then(async response => ({ response, data: await response.json() }))];
    if (isRoundTrip) {
      const returning = new URLSearchParams({ route: oppositeRoute, date: returnDateInput.value, departure: returnDeparture.value, vessel: returnVessel.value, passengers: passengerCount.value });
      requests.push(fetch(`availability.php?${returning}`, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then(async response => ({ response, data: await response.json() })));
    }
    output.textContent = 'Checking…';
    if (returnAvailability) returnAvailability.textContent = isRoundTrip ? 'Checking return seats…' : 'Not needed for a one-way trip.';
    try {
      const results = await Promise.all(requests);
      if (requestId !== availabilityRequest) return;
      for (const result of results) if (!result.response.ok) throw new Error(result.data.error || 'Availability check failed');
      const outboundData = results[0].data;
      const returnData = isRoundTrip ? results[1].data : null;
      output.textContent = `${outboundData.availableSeats} / ${outboundData.capacity} seats left`;
      availability.textContent = outboundData.closed
        ? outboundData.message
        : (outboundData.full ? 'This vessel is fully booked for that day. Try booking the next day.' : `${outboundData.availableSeats} seat(s) available for the outbound trip`);
      document.querySelectorAll('.summary-seat-note span').forEach(note => { note.textContent = output.textContent; });
      if (returnData && returnAvailability) {
        returnAvailability.textContent = returnData.closed
          ? returnData.message
          : (returnData.full ? 'Return sailing is fully booked. Please choose another return date.' : `${returnData.availableSeats} / ${returnData.capacity} seats available for the return sailing.`);
      }
      if (continueButton) continueButton.disabled = !outboundData.canBook || (returnData && !returnData.canBook);
    } catch (error) {
      if (requestId !== availabilityRequest) return;
      output.textContent = 'Seat count unavailable';
      if (returnAvailability && isRoundTrip) returnAvailability.textContent = 'Could not refresh return seats. Availability will be checked during booking.';
      availability.textContent = 'We could not refresh seats just now. Availability will be checked again when you book.';
      if (continueButton) continueButton.disabled = false;
    }
  }  if (form) {
  function selectedRoute() {
    return form.querySelector('input[name="route"]:checked').value;
  }
  function oppositeRoute(route) { return route === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy'; }
  function updateReturnRoute() {
    if (!returnDeparture || !returnVessel) return;
    const route = oppositeRoute(selectedRoute());
    const times = schedules[route] || [];
    const returnDate = returnDateInput.value || dateInput.value;
    const outboundTimestamp = departureTimestamp(dateInput.value, departure.value);
    updateDepartureOptions(returnDeparture, times, returnDate, returnDate === dateInput.value ? outboundTimestamp : 0);
    setScheduledVessel(returnVessel, route, returnDeparture.value);
    const [from, to] = routeLabels[route];
    document.querySelector('#returnRouteHint').textContent = `${from} → ${to}`;
  }
  function updateTripType() {
    const isRoundTrip = form.querySelector('input[name="trip_type"]:checked').value === 'round_trip';
    returnTripFields.hidden = !isRoundTrip;
    form.querySelectorAll('.trip-type-option').forEach(label => label.classList.toggle('selected', label.querySelector('input').checked));
    returnDateInput.required = isRoundTrip;
    returnDeparture.required = isRoundTrip;
    returnVessel.required = isRoundTrip;
    returnDateInput.min = dateInput.value;
    if (returnDateInput.value && returnDateInput.value < dateInput.value) returnDateInput.value = dateInput.value;
    updateReturnRoute();
  }

  function updateRoute() {
    const route = form.querySelector('input[name="route"]:checked').value;
    const available = schedules[route] || [];
    updateDepartureOptions(departure, available, dateInput.value);
    setScheduledVessel(vesselSelect, route, departure.value);
    form.querySelectorAll('.route-option').forEach(label => {
      label.classList.toggle('selected', label.querySelector('input').checked);
    });
    updateReturnRoute();
  }

  function updateDateMessage() {
    if (!dateInput.value) {
      availability.textContent = 'Choose a date for your trip';
      return;
    }
    const [year, month, day] = dateInput.value.split('-').map(Number);
    const date = new Date(year, month - 1, day);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    availability.textContent = date.getTime() === today.getTime()
      ? 'Trips are scheduled for today'
      : `Selected date: ${date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })}`;
  }

  // Rebuild the booking chooser into real selectable sailing cards while keeping
  // the named backend controls as the authoritative form values.
  const tripTypeField = tripStep.querySelector('.trip-type-field');
  const routeField = tripStep.querySelector('.route-field');
  const datePassengerRow = tripStep.querySelector('.form-row');
  const scheduleRow = departure.closest('.form-row');
  const scheduleField = departure.closest('.schedule-field');
  const vesselField = vesselSelect.closest('.vessel-field');
  const returnFields = tripStep.querySelector('#returnTripFields');
  const availabilityPanel = tripStep.querySelector('.availability');
  const continueTrip = tripStep.querySelector('#continueTrip');
  continueTrip.innerHTML = 'Continue to Passengers <span aria-hidden="true">→</span>';
  continueTrip.disabled = false;
  const secureNote = tripStep.querySelector('.secure-note');
  const tripTypeCard = document.createElement('section');
  tripTypeCard.className = 'booking-panel-card trip-type-card';
  tripTypeCard.append(tripTypeField);
  const routeCard = document.createElement('section');
  routeCard.className = 'booking-panel-card route-card';
  routeCard.append(routeField);
  const sailingCard = document.createElement('section');
  sailingCard.className = 'booking-panel-card sailing-card';
  const sailingHeading = document.createElement('div');
  sailingHeading.className = 'sailing-card-heading';
  sailingHeading.innerHTML = '<div><span class="booking-panel-kicker">YOUR CROSSING</span><h2 class="sailing-route-title"></h2></div><span class="sailing-live-label"><i></i> Seats update live</span>';
  const datePassengerCard = document.createElement('div');
  datePassengerCard.className = 'booking-control-card';
  datePassengerCard.append(datePassengerRow);
  const vesselControl = document.createElement('div');
  vesselControl.className = 'sailing-vessel-control';
  vesselControl.append(vesselField);
  sailingHeading.append(vesselControl);
  const sailingTitle = document.createElement('div');
  sailingTitle.className = 'sailing-list-heading';
  sailingTitle.innerHTML = '<h3>Pick a departure</h3><span class="sailing-updated-label">Updated live</span>';
  const sailingOptions = document.createElement('div');
  sailingOptions.className = 'sailing-options';
  sailingOptions.setAttribute('role', 'radiogroup');
  sailingOptions.setAttribute('aria-label', 'Available departures');
  const selectedSailing = document.createElement('div');
  selectedSailing.className = 'selected-sailing-summary';
  selectedSailing.hidden = true;
  const hiddenDeparture = document.createElement('div');
  hiddenDeparture.className = 'booking-visually-hidden';
  hiddenDeparture.append(scheduleField);
  sailingCard.append(sailingHeading, datePassengerCard, hiddenDeparture, sailingTitle, selectedSailing, sailingOptions, returnFields, availabilityPanel, continueTrip, secureNote);
  tripStep.replaceChildren(tripTypeCard, routeCard, sailingCard);

  // Give return sailings the same live selectable-card picker as outbound.
  const returnDateRow = returnDateInput.closest('.form-row');
  const returnScheduleRow = returnDeparture.closest('.form-row');
  const returnScheduleField = returnDeparture.closest('.field');
  const returnVesselField = returnVessel.closest('.field');
  const returnHiddenDeparture = document.createElement('div');
  returnHiddenDeparture.className = 'booking-visually-hidden';
  returnHiddenDeparture.append(returnScheduleField);
  const returnSailingHeading = document.createElement('div');
  returnSailingHeading.className = 'sailing-card-heading return-sailing-heading';
  returnSailingHeading.innerHTML = '<div><span class="booking-panel-kicker">RETURN CROSSING</span><h2>Choose your return sailing</h2></div><span class="sailing-live-label"><i></i> Seats update live</span>';
  const returnVesselControl = document.createElement('div');
  returnVesselControl.className = 'sailing-vessel-control';
  returnVesselControl.append(returnVesselField);
  returnSailingHeading.append(returnVesselControl);
  const returnSailingTitle = document.createElement('div');
  returnSailingTitle.className = 'sailing-list-heading';
  returnSailingTitle.innerHTML = '<h3>Pick a return departure</h3><span class="sailing-updated-label">Updated live</span>';
  const returnSelectedSailing = document.createElement('div');
  returnSelectedSailing.className = 'selected-sailing-summary return-selected-sailing-summary';
  returnSelectedSailing.hidden = true;
  const returnSailingOptions = document.createElement('div');
  returnSailingOptions.className = 'sailing-options return-sailing-options';
  returnSailingOptions.setAttribute('role', 'radiogroup');
  returnSailingOptions.setAttribute('aria-label', 'Available return departures');
  returnScheduleRow.remove();
  const originalReturnAvailability = returnFields.querySelector('#returnAvailability');
  returnFields.replaceChildren(returnDateRow, returnHiddenDeparture, returnSailingHeading, returnSailingTitle, returnSelectedSailing, returnSailingOptions, originalReturnAvailability);

  const passengerPrimary = passengerStep.querySelector('.booking-primary') || passengerStep;
  const leadNameField = [...passengerPrimary.querySelectorAll('.field')].find(field => field.querySelector('[name="full_name"]'));
  leadNameField?.classList.add('booking-visually-hidden');
  const contactRow = passengerPrimary.querySelector('.form-row');
  const firstTravelerCard = travelerRows.querySelector('.traveler-row');
  if (contactRow && firstTravelerCard) {
    [...contactRow.children].forEach(field => {
      field.classList.add('passenger-contact-field');
      if (field.querySelector('[name="email"]')) field.classList.add('passenger-email-field');
      if (field.querySelector('[name="phone"]')) field.classList.add('passenger-phone-field');
      firstTravelerCard.append(field);
    });
    contactRow.remove();
  }
  const travelerHeading = passengerPrimary.querySelector('#travelerTitle');
  if (travelerHeading) travelerHeading.textContent = 'Passenger details';
  const passengerHeading = document.createElement('div');
  passengerHeading.className = 'passenger-step-heading';
  passengerHeading.innerHTML = '<span class="booking-panel-kicker">PASSENGER DETAILS</span><h2>Who’s traveling?</h2><p>Enter each traveler’s details as they appear on a valid ID.</p>';
  passengerPrimary.querySelector('#backToTrip')?.after(passengerHeading);
  passengerStep.querySelector('#backToTrip').textContent = '← Back to trip details';
  passengerStep.querySelector('#backToTrip').classList.add('booking-visually-hidden');
  const originalPageHeading = document.querySelector('#bookingPageTitle');
  const originalPageHeadingText = originalPageHeading?.textContent || '';
  const pageKicker = document.querySelector('.booking-page-title .route-search-kicker');
  const pageSubtitle = document.querySelector('.booking-page-title p');

  let sailingRequest = 0;
  let returnSailingRequest = 0;
  let departureChosen = false;
  let returnDepartureChosen = false;
  async function renderSailingOptions() {
    const renderId = ++sailingRequest;
    const route = form.querySelector('input[name="route"]:checked').value;
    const [from, to] = routeLabels[route];
    sailingHeading.querySelector('.sailing-route-title').textContent = `${from} → ${to}`;
    sailingOptions.replaceChildren();
    const times = (schedules[route] || []).filter(time => departureTimestamp(dateInput.value, time) > currentServerTime());
    if (!times.length) {
      const empty = document.createElement('p');
      empty.className = 'sailing-empty-state';
      empty.textContent = 'No future departures for this date. Choose another day.';
      sailingOptions.append(empty);
      return;
    }
    const selectedTime = departure.value;
    const chosenTimeAvailable = departureChosen && times.includes(selectedTime);
    sailingOptions.hidden = chosenTimeAvailable;
    selectedSailing.hidden = !chosenTimeAvailable;
    selectedSailing.replaceChildren();
    if (chosenTimeAvailable) {
      const chosen = document.createElement('strong');
      chosen.textContent = `${selectedTime} · ${vesselSelect.value || 'Choose a vessel'}`;
      const change = document.createElement('button');
      change.type = 'button';
      change.className = 'change-departure-button';
      change.textContent = 'Change departure';
      change.addEventListener('click', () => {
        departureChosen = false;
        renderSailingOptions();
      });
      selectedSailing.append(chosen, change);
      return;
    }
    const queries = times.map(time => {
      const vesselName = assignedVessel(route, time);
      const params = new URLSearchParams({ route, date: dateInput.value, departure: time, vessel: vesselName, passengers: passengerCount.value });
      return fetch(`availability.php?${params}`, { headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then(async response => ({ ok: response.ok, data: await response.json() }))
        .catch(() => ({ ok: false, data: {} }));
    });
    const results = await Promise.all(queries);
    if (renderId !== sailingRequest) return;
    times.forEach((time, index) => {
      const result = results[index];
      const data = result.data || {};
      const vesselName = assignedVessel(route, time);
      const selectable = result.ok ? Boolean(data.canBook) : true;
      const card = document.createElement('button');
      card.type = 'button';
      card.className = `sailing-option${time === selectedTime ? ' is-selected' : ''}${selectable ? '' : ' is-unavailable'}${data.full ? ' is-full' : ''}${data.closed ? ' is-closed' : ''}`;
      card.setAttribute('role', 'radio');
      card.setAttribute('aria-checked', String(time === selectedTime));
      card.disabled = !selectable;
      const timeCopy = document.createElement('strong');
      timeCopy.className = 'sailing-time';
      timeCopy.textContent = time;
      const vesselCopy = document.createElement('span');
      vesselCopy.className = 'sailing-vessel-name';
      vesselCopy.textContent = vesselName || 'Choose a vessel';
      const vesselType = document.createElement('small');
      vesselType.textContent = 'Scheduled vessel';
      const description = document.createElement('span');
      description.className = 'sailing-vessel-copy';
      description.append(vesselCopy, vesselType);
      const progress = document.createElement('span');
      progress.className = 'sailing-seat-track';
      const fill = document.createElement('i');
      const capacity = Number(data.capacity) || 0;
      const seats = Number(data.availableSeats) || 0;
      fill.style.width = capacity ? `${Math.max(0, Math.min(100, (seats / capacity) * 100))}%` : '0%';
      progress.append(fill);
      const seatCopy = document.createElement('span');
      seatCopy.className = 'sailing-seat-copy';
      seatCopy.textContent = result.ok ? (data.closed ? `${seats} of ${capacity} seats · booking closed` : `${seats} of ${capacity} seats left`) : 'Seat availability unavailable';
      card.append(timeCopy, description, progress, seatCopy);
      card.addEventListener('click', () => {
        departure.value = time;
        departureChosen = true;
        departure.dispatchEvent(new Event('change', { bubbles: true }));
      });
      sailingOptions.append(card);
    });
  }

  async function renderReturnSailingOptions() {
    const renderId = ++returnSailingRequest;
    if (form.querySelector('input[name="trip_type"]:checked').value !== 'round_trip') {
      returnSailingOptions.replaceChildren();
      return;
    }
    const route = oppositeRoute(selectedRoute());
    const [from, to] = routeLabels[route];
    const returnDate = returnDateInput.value || dateInput.value;
    const isSameDay = returnDate === dateInput.value;
    const outboundTime = departure.value;
    const times = (schedules[route] || []).filter(time => {
      const timestamp = departureTimestamp(returnDate, time);
      return timestamp > currentServerTime() && (!isSameDay || toMinutes(time) > toMinutes(outboundTime));
    });
    returnSailingOptions.replaceChildren();
    if (!times.length) {
      const empty = document.createElement('p');
      empty.className = 'sailing-empty-state';
      empty.textContent = 'No return departures are available for this date. Choose another day.';
      returnSailingOptions.append(empty);
      returnSailingOptions.hidden = false;
      returnSelectedSailing.hidden = true;
      return;
    }
    const selectedTime = returnDeparture.value;
    const chosenTimeAvailable = returnDepartureChosen && times.includes(selectedTime);
    returnSailingOptions.hidden = chosenTimeAvailable;
    returnSelectedSailing.hidden = !chosenTimeAvailable;
    returnSelectedSailing.replaceChildren();
    if (chosenTimeAvailable) {
      const chosen = document.createElement('strong');
      chosen.textContent = `${selectedTime} · ${returnVessel.value || 'Choose a vessel'}`;
      const change = document.createElement('button');
      change.type = 'button';
      change.className = 'change-departure-button';
      change.textContent = 'Change departure';
      change.addEventListener('click', () => {
        returnDepartureChosen = false;
        renderReturnSailingOptions();
      });
      returnSelectedSailing.append(chosen, change);
      return;
    }
    const results = await Promise.all(times.map(time => {
      const vesselName = assignedVessel(route, time);
      const params = new URLSearchParams({ route, date: returnDate, departure: time, vessel: vesselName, passengers: passengerCount.value });
      return fetch(`availability.php?${params}`, { headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then(async response => ({ ok: response.ok, data: await response.json() }))
        .catch(() => ({ ok: false, data: {} }));
    }));
    if (renderId !== returnSailingRequest) return;
    times.forEach((time, index) => {
      const result = results[index];
      const data = result.data || {};
      const vesselName = assignedVessel(route, time);
      const selectable = result.ok ? Boolean(data.canBook) : true;
      const card = document.createElement('button');
      card.type = 'button';
      card.className = `sailing-option${time === selectedTime ? ' is-selected' : ''}${selectable ? '' : ' is-unavailable'}${data.full ? ' is-full' : ''}${data.closed ? ' is-closed' : ''}`;
      card.setAttribute('role', 'radio');
      card.setAttribute('aria-checked', String(time === selectedTime));
      card.disabled = !selectable;
      const timeCopy = document.createElement('strong');
      timeCopy.className = 'sailing-time';
      timeCopy.textContent = time;
      const vesselCopy = document.createElement('span');
      vesselCopy.className = 'sailing-vessel-name';
      vesselCopy.textContent = vesselName || 'Choose a vessel';
      const description = document.createElement('span');
      description.className = 'sailing-vessel-copy';
      const scheduled = document.createElement('small');
      scheduled.textContent = 'Scheduled vessel';
      description.append(vesselCopy, scheduled);
      const progress = document.createElement('span');
      progress.className = 'sailing-seat-track';
      const fill = document.createElement('i');
      const capacity = Number(data.capacity) || 0;
      const seats = Number(data.availableSeats) || 0;
      fill.style.width = capacity ? `${Math.max(0, Math.min(100, seats / capacity * 100))}%` : '0%';
      progress.append(fill);
      const seatCopy = document.createElement('span');
      seatCopy.className = 'sailing-seat-copy';
      seatCopy.textContent = result.ok ? (data.closed ? `${seats} of ${capacity} seats · booking closed` : `${seats} of ${capacity} seats left`) : 'Seat availability unavailable';
      card.append(timeCopy, description, progress, seatCopy);
      card.addEventListener('click', () => {
        returnDeparture.value = time;
        returnDepartureChosen = true;
        returnDeparture.dispatchEvent(new Event('change', { bubbles: true }));
      });
      returnSailingOptions.append(card);
    });
  }

  // Show useful itinerary details before submission, then submit the original
  // secure form only from the final review step.
  const passengerSubmit = passengerStep.querySelector('button[type="submit"]');
  passengerSubmit.type = 'button';
  passengerSubmit.id = 'reviewBooking';
  passengerSubmit.innerHTML = 'Review booking <span>→</span>';
  const reviewStep = document.createElement('div');
  reviewStep.className = 'booking-step booking-layout review-step';
  reviewStep.id = 'reviewStep';
  reviewStep.hidden = true;
  const reviewPrimary = document.createElement('section');
  reviewPrimary.className = 'booking-primary booking-panel-card booking-review-card';
  reviewPrimary.innerHTML = '<div class="review-heading"><span class="booking-panel-kicker">FINAL CHECK</span><h2>Review your booking</h2><p>Check your trip and passenger information before sending your request.</p></div><section class="review-itinerary-card"><div class="review-section-heading"><span class="review-section-icon" aria-hidden="true">↗</span><div><h3>Trip itinerary</h3><p>Confirm your sailing details</p></div><span class="review-ready-badge">Ready</span></div><div class="review-trip-details"></div></section><section class="review-travelers-card"><div class="review-section-heading"><span class="review-section-icon" aria-hidden="true">♙</span><div><h3>Passengers</h3><p>Traveler details for this booking</p></div><span class="review-traveler-count"></span></div><div class="review-passenger-list"></div></section><button class="primary-button review-submit" type="submit">Submit booking request <span>→</span></button><p class="fine-print">Your booking is pending until port staff confirm it.</p>';
  const reviewAside = document.createElement('aside');
  reviewAside.className = 'booking-summary review-summary';
  reviewAside.innerHTML = '<h2>Your trip</h2><div class="summary-route"><span class="summary-kicker">OUTBOUND</span><strong class="summary-outbound"></strong><small><span class="summary-date"></span> <span>•</span> <span class="summary-time"></span></small><small class="summary-vessel"></small></div><div class="summary-route summary-return" hidden><span class="summary-kicker">RETURN</span><strong class="summary-inbound"></strong><small><span class="summary-return-date"></span> <span>•</span> <span class="summary-return-time"></span></small><small class="summary-return-vessel"></small></div><div class="summary-passengers"><span>Passengers</span><strong class="summary-count"></strong></div><div class="summary-passenger-list"></div><div class="summary-seat-note"><i></i><span>Live seat availability</span></div>';
  const reviewReturnSeats = document.createElement('div');
  reviewReturnSeats.className = 'summary-return-seat-note';
  reviewReturnSeats.hidden = true;
  reviewReturnSeats.innerHTML = '<strong>Return seats</strong><span></span>';
  reviewAside.querySelector('.summary-seat-note').after(reviewReturnSeats);
  reviewStep.append(reviewPrimary, reviewAside);
  form.append(reviewStep);

  const updateProgress = () => {
    const activeStep = !tripStep.hidden ? 1 : (!passengerStep.hidden ? 2 : 3);
    const progressItems = [...document.querySelectorAll('.booking-progress button')];
    progressItems.forEach((item, index) => {
      item.classList.toggle('is-current', index + 1 === activeStep);
      item.classList.toggle('is-complete', index + 1 < activeStep);
      if (index + 1 === activeStep) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
      item.querySelector('b').textContent = index + 1 < activeStep ? '✓' : String(index + 1);
    });
    if (originalPageHeading) {
      originalPageHeading.textContent = activeStep === 1 ? originalPageHeadingText : (activeStep === 2 ? 'Who’s traveling?' : 'Review your booking');
    }
    if (pageKicker) pageKicker.textContent = activeStep === 1 ? 'YOUR FERRY CROSSING' : (activeStep === 2 ? 'PASSENGER DETAILS' : 'FINAL CHECK');
    if (pageSubtitle) pageSubtitle.textContent = activeStep === 1
      ? 'Choose your sailing and add passenger details to send a booking request.'
      : (activeStep === 2 ? 'Enter each traveler’s name and age, plus a contact number for booking updates.' : 'Check your sailing and passenger details before sending your booking request.');
    const pageBackLink = document.querySelector('.booking-page-main > .back-link');
    if (pageBackLink) pageBackLink.hidden = activeStep > 1;
  };
  const stepObserver = new MutationObserver(updateProgress);
  [tripStep, passengerStep, reviewStep].forEach(step => stepObserver.observe(step, { attributes: true, attributeFilter: ['hidden'] }));
  document.querySelector('#reviewBooking').addEventListener('click', () => {
    if (!form.reportValidity()) return;
    tripStep.hidden = true;
    passengerStep.hidden = true;
    reviewStep.hidden = false;
    const route = form.querySelector('input[name="route"]:checked').value;
    const [from, to] = routeLabels[route];
    const detail = reviewPrimary.querySelector('.review-trip-details');
    const formatTripDate = value => {
      const [year, month, day] = value.split('-').map(Number);
      return new Date(year, month - 1, day).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    };
    const makeSegment = (label, segmentFrom, segmentTo, date, time, vessel) => {
      const segment = document.createElement('div');
      segment.className = 'review-segment';
      const direction = document.createElement('span');
      direction.className = 'review-segment-label';
      direction.textContent = label;
      const routeName = document.createElement('strong');
      routeName.className = 'review-segment-route';
      routeName.textContent = `${segmentFrom} → ${segmentTo}`;
      const meta = document.createElement('div');
      meta.className = 'review-segment-meta';
      [formatTripDate(date), time, vessel].forEach((value, index) => {
        const detailItem = document.createElement('span');
        detailItem.textContent = value;
        if (index === 0) detailItem.classList.add('review-date');
        meta.append(detailItem);
      });
      segment.append(direction, routeName, meta);
      return segment;
    };
    detail.replaceChildren(makeSegment('OUTBOUND', from, to, dateInput.value, departure.value, vesselSelect.value));
    if (form.querySelector('[name="trip_type"]:checked').value === 'round_trip') {
      const [returnFrom, returnTo] = routeLabels[route === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy'];
      detail.append(makeSegment('RETURN', returnFrom, returnTo, returnDateInput.value, returnDeparture.value, returnVessel.value));
    }
    const passengerList = reviewPrimary.querySelector('.review-passenger-list');
    passengerList.replaceChildren(...[...travelerRows.querySelectorAll('[name="traveler_names[]"]')].map(input => {
      const item = document.createElement('article');
      item.className = 'review-passenger-card';
      const age = input.closest('.traveler-row')?.querySelector('[name="traveler_ages[]"]')?.value || '';
      const type = age ? travelerLabels[classificationForAge(Number(age))] : '';
      const avatar = document.createElement('span');
      avatar.className = 'review-passenger-avatar';
      avatar.textContent = (input.value.trim().charAt(0) || 'P').toUpperCase();
      const copy = document.createElement('div');
      copy.className = 'review-passenger-copy';
      const name = document.createElement('strong');
      name.textContent = input.value;
      const passengerMeta = document.createElement('span');
      passengerMeta.textContent = `Age ${age}${type ? ` · ${type}` : ''}`;
      copy.append(name, passengerMeta);
      item.append(avatar, copy);
      return item;
    }));
    reviewPrimary.querySelector('.review-traveler-count').textContent = `${passengerList.children.length} ${passengerList.children.length === 1 ? 'traveler' : 'travelers'}`;
    history.replaceState(null, '', `${window.location.pathname}${window.location.search}#reviewStep`);
    reviewStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
    updateProgress();
  });
  document.querySelector('#backToPassengers')?.addEventListener('click', () => {
    reviewStep.hidden = true;
    passengerStep.hidden = false;
    history.replaceState(null, '', `${window.location.pathname}${window.location.search}#passengerStep`);
    passengerStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
    updateProgress();
  });

  form.querySelectorAll('input[name="route"]').forEach(input => input.addEventListener('change', () => { departureChosen = false; returnDepartureChosen = false; updateRoute(); renderSailingOptions(); renderReturnSailingOptions(); refreshSeatAvailability(); }));
  document.querySelectorAll('[data-select-route]').forEach(button => button.addEventListener('click', () => {
    const routeInput = form.querySelector(`input[name="route"][value="${button.dataset.selectRoute}"]`);
    if (!routeInput) return;
    routeInput.checked = true;
    routeInput.dispatchEvent(new Event('change', { bubbles: true }));
    setBookingPanelOpen(true);
    bookingCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    bookingRollTrigger.focus({ preventScroll: true });
  }));
  form.querySelectorAll('input[name="trip_type"]').forEach(input => input.addEventListener('change', () => { updateTripType(); updateReturnRoute(); renderReturnSailingOptions(); refreshSeatAvailability(); }));
  form.addEventListener('booking:reset', () => { departureChosen = false; returnDepartureChosen = false; updateRoute(); updateDateMessage(); updateTripType(); renderSailingOptions(); renderReturnSailingOptions(); refreshSeatAvailability(); form.dispatchEvent(new Event('change', { bubbles: true })); });
  dateInput.addEventListener('change', () => { departureChosen = false; returnDepartureChosen = false; updateDateMessage(); updateTripType(); updateRoute(); renderSailingOptions(); renderReturnSailingOptions(); refreshSeatAvailability(); });
  departure.addEventListener('change', () => { returnDepartureChosen = false; setScheduledVessel(vesselSelect, selectedRoute(), departure.value); updateReturnRoute(); renderSailingOptions(); renderReturnSailingOptions(); refreshSeatAvailability(); });
  vesselSelect.addEventListener('change', () => { renderSailingOptions(); refreshSeatAvailability(); });
  returnDateInput.addEventListener('change', () => { returnDepartureChosen = false; updateReturnRoute(); renderReturnSailingOptions(); refreshSeatAvailability(); });
  returnDeparture.addEventListener('change', () => { setScheduledVessel(returnVessel, oppositeRoute(selectedRoute()), returnDeparture.value); renderReturnSailingOptions(); refreshSeatAvailability(); });
  returnVessel.addEventListener('change', () => { renderReturnSailingOptions(); refreshSeatAvailability(); });
  passengerCount.addEventListener('change', () => { renderTravelers(); formatTravelerRows(); renderSailingOptions(); renderReturnSailingOptions(); refreshSeatAvailability(); });
  renderTravelers();
  formatTravelerRows();
  form.querySelector('[name="full_name"]')?.addEventListener('input', event => {
    const first = travelerRows?.querySelector('[name="traveler_names[]"]');
    if (first && document.activeElement !== first) first.value = event.target.value;
  });
  form.addEventListener('submit', event => {
    if (!form.reportValidity()) event.preventDefault();
  });
  updateRoute();
  updateDateMessage();
  updateTripType();
  renderSailingOptions();
  renderReturnSailingOptions();
  refreshSeatAvailability();

  let departureToastTimer;
  function showDepartureToast(message) {
    document.querySelector('.booking-validation-toast')?.remove();
    window.clearTimeout(departureToastTimer);
    const toast = document.createElement('div');
    toast.className = 'booking-validation-toast';
    toast.setAttribute('role', 'alert');
    const icon = document.createElement('span');
    icon.className = 'booking-validation-toast-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = '!';
    const text = document.createElement('span');
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.textContent = '×';
    close.addEventListener('click', () => toast.remove());
    toast.append(icon, text, close);
    document.body.append(toast);
    departureToastTimer = window.setTimeout(() => toast.remove(), 4200);
  }

  document.querySelector('#continueTrip')?.addEventListener('click', () => {
    if (!departureChosen || !departure.value) {
      showDepartureToast('Please select a departure before continuing.');
      return;
    }
    const todayText = new Date().toLocaleDateString('en-CA');
    if (!dateInput.value || dateInput.value < todayText) {
      dateInput.setCustomValidity('Choose today or a future travel date.');
      dateInput.reportValidity();
      dateInput.addEventListener('change', () => dateInput.setCustomValidity(''), { once: true });
      return;
    }
    if (form.querySelector('input[name="trip_type"]:checked').value === 'round_trip') {
      updateTripType();
      if (!returnDepartureChosen || !returnDeparture.value) {
        showDepartureToast('Please select a return departure before continuing.');
        return;
      }
      if (!returnDateInput.reportValidity()) return;
      if (returnDateInput.value === dateInput.value) {
        const toMinutes = label => { const [clock, period] = label.split(' '); let [hour, minute] = clock.split(':').map(Number); hour = hour % 12 + (period === 'PM' ? 12 : 0); return hour * 60 + minute; };
        if (toMinutes(returnDeparture.value) <= toMinutes(departure.value)) {
          returnDeparture.setCustomValidity('For a same-day round trip, choose a return departure after the outbound departure.');
          returnDeparture.reportValidity();
          returnDeparture.addEventListener('change', () => returnDeparture.setCustomValidity(''), { once: true });
          return;
        }
      }
    }
    tripStep.hidden = true;
    passengerStep.hidden = false;
    history.replaceState(null, '', `${window.location.pathname}${window.location.search}#passengerStep`);
    passengerStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
    updateProgress();
    passengerStep.querySelector('input[name="full_name"]').focus();
  });

  document.querySelector('#backToTrip')?.addEventListener('click', () => {
    passengerStep.hidden = true;
    tripStep.hidden = false;
    history.replaceState(null, '', `${window.location.pathname}${window.location.search}`);
    tripStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
    updateProgress();
  });

  if (form.querySelector('.error-panel')) {
    tripStep.hidden = false;
    passengerStep.hidden = false;
    if (form.querySelector('input[name="trip_type"]:checked').value === 'round_trip') {
      updateTripType();
      if (!returnDateInput.reportValidity()) return;
      if (returnDateInput.value === dateInput.value) {
        const toMinutes = label => { const [clock, period] = label.split(' '); let [hour, minute] = clock.split(':').map(Number); hour = hour % 12 + (period === 'PM' ? 12 : 0); return hour * 60 + minute; };
        if (toMinutes(returnDeparture.value) <= toMinutes(departure.value)) {
          returnDeparture.setCustomValidity('For a same-day round trip, choose a return departure after the outbound departure.');
          returnDeparture.reportValidity();
          returnDeparture.addEventListener('change', () => returnDeparture.setCustomValidity(''), { once: true });
          return;
        }
      }
    }
    history.replaceState(null, '', `${window.location.pathname}${window.location.search}#passengerStep`);
    form.querySelector('.error-panel').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  }

  // Arrange the existing validated fields into the two-column reference layout.
  const bookingTitle = document.querySelector('.booking-page-title');
  if (bookingTitle && !document.querySelector('.booking-progress')) {
    const progress = document.createElement('div');
    progress.className = 'booking-progress';
    progress.setAttribute('aria-label', 'Booking progress');
    progress.innerHTML = '<button class="is-current" type="button" aria-current="step" aria-label="Step 1: Trip details"><b>1</b><span>Trip Details</span></button><i aria-hidden="true"></i><button type="button" aria-label="Step 2: Passenger information"><b>2</b><span>Passenger Information</span></button><i aria-hidden="true"></i><button type="button" aria-label="Step 3: Review and confirm"><b>3</b><span>Review &amp; Confirm</span></button>';
    bookingTitle.after(progress);
  }
  document.querySelectorAll('.booking-progress button').forEach((button, index) => {
    button.addEventListener('click', () => {
      const currentStep = !tripStep.hidden ? 1 : (!passengerStep.hidden ? 2 : 3);
      if (index === 0 && currentStep !== 1) {
        tripStep.hidden = false;
        passengerStep.hidden = true;
        reviewStep.hidden = true;
        history.replaceState(null, '', `${window.location.pathname}${window.location.search}`);
        tripStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
        updateProgress();
      } else if (index === 1 && currentStep === 1) {
        document.querySelector('#continueTrip')?.click();
      } else if (index === 1 && currentStep === 3) {
        reviewStep.hidden = true;
        tripStep.hidden = true;
        passengerStep.hidden = false;
        history.replaceState(null, '', `${window.location.pathname}${window.location.search}#passengerStep`);
        passengerStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
        updateProgress();
      } else if (index === 2 && currentStep === 1) {
        // Keep the normal trip validation before opening passenger details.
        document.querySelector('#continueTrip')?.click();
      } else if (index === 2 && currentStep === 2) {
        document.querySelector('#reviewBooking')?.click();
      }
    });
  });
  const makeSummary = passenger => {
    const aside = document.createElement('aside');
    aside.className = `booking-summary${passenger ? ' passenger-summary' : ''}`;
    aside.innerHTML = '<h2><span aria-hidden="true">▤</span> Booking Summary</h2><div class="summary-route"><span class="summary-kicker">OUTBOUND</span><strong class="summary-outbound"></strong><small><span class="summary-date"></span> <span>•</span> <span class="summary-time"></span></small><small class="summary-vessel"></small></div><img class="summary-vessel-photo" src="assets/bg.jpeg" alt="Ferry crossing the water near Tingloy" loading="lazy"><div class="summary-route summary-return" hidden><span class="summary-kicker">RETURN</span><strong class="summary-inbound"></strong><small><span class="summary-return-date"></span> <span>•</span> <span class="summary-return-time"></span></small><small class="summary-return-vessel"></small></div><div class="summary-passengers"><span>Passengers</span><strong class="summary-count"></strong></div><div class="summary-passenger-list"></div><div class="summary-seat-note"><i></i><span>Live seat availability for your selected sailing.</span></div><p class="summary-payment-note"><span aria-hidden="true">ⓘ</span> Fare is for reference only. No payment is required at this time.</p>';
    const returnSeats = document.createElement('div');
    returnSeats.className = 'summary-return-seat-note';
    returnSeats.hidden = true;
    returnSeats.innerHTML = '<strong>Return seats</strong><span></span>';
    aside.querySelector('.summary-seat-note').after(returnSeats);
    if (passenger) {
      const reviewButton = document.createElement('button');
      reviewButton.type = 'button';
      reviewButton.className = 'primary-button summary-action';
      reviewButton.textContent = 'Review booking →';
      reviewButton.addEventListener('click', () => document.querySelector('#reviewBooking')?.click());
      const backLink = document.createElement('button');
      backLink.type = 'button';
      backLink.className = 'summary-back-link';
      backLink.textContent = 'Back to trip details';
      backLink.addEventListener('click', () => document.querySelector('#backToTrip')?.click());
      aside.append(reviewButton, backLink);
    } else {
      const resetButton = document.createElement('button');
      resetButton.type = 'button';
      resetButton.className = 'summary-reset';
      resetButton.textContent = 'Reset';
      resetButton.addEventListener('click', () => {
        form.reset();
        form.dispatchEvent(new Event('booking:reset'));
      });
      aside.append(resetButton);
    }
    return aside;
  };
  const syncSummary = () => {
    if (!form) return;
    const route = form.querySelector('input[name="route"]:checked').value;
    const [from, to] = routeLabels[route];
    const isRoundTrip = form.querySelector('[name="trip_type"]:checked').value === 'round_trip';
    const readableDate = value => {
      if (!value) return 'Choose a date';
      const [year, month, day] = value.split('-').map(Number);
      return new Date(year, month - 1, day).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    };
    document.querySelectorAll('.booking-summary').forEach(aside => {
      aside.querySelector('.summary-outbound').textContent = `${from} → ${to}`;
      aside.querySelector('.summary-date').textContent = readableDate(dateInput.value);
      aside.querySelector('.summary-time').textContent = departure.value || 'Choose a sailing';
      aside.querySelector('.summary-vessel').textContent = vesselSelect.value;
      aside.querySelector('.summary-count').textContent = `${passengerCount.value} ${passengerCount.value === '1' ? 'passenger' : 'passengers'}`;
      const passengerList = aside.querySelector('.summary-passenger-list');
      passengerList.replaceChildren(...[...travelerRows.querySelectorAll('[name="traveler_names[]"]')].map(input => {
        const passenger = document.createElement('p');
        const age = input.closest('.traveler-row')?.querySelector('[name="traveler_ages[]"]')?.value;
        const category = age ? travelerLabels[classificationForAge(Number(age))] : '';
        passenger.textContent = `${input.value || 'Passenger'}${category ? ` · ${category}` : ''}`;
        return passenger;
      }));
      const returning = aside.querySelector('.summary-return');
      returning.hidden = !isRoundTrip;
      const returnSeatNote = aside.querySelector('.summary-return-seat-note');
      if (returnSeatNote) {
        returnSeatNote.hidden = !isRoundTrip;
        const returnStatus = document.querySelector('#returnAvailability');
        returnSeatNote.querySelector('span').textContent = returnStatus?.textContent || 'Choose a return sailing';
      }
      if (isRoundTrip) {
        const returnCode = route === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
        const [returnFrom, returnTo] = routeLabels[returnCode];
        aside.querySelector('.summary-inbound').textContent = `${returnFrom} → ${returnTo}`;
        aside.querySelector('.summary-return-date').textContent = readableDate(returnDateInput.value);
        aside.querySelector('.summary-return-time').textContent = returnDeparture.value || 'Choose a sailing';
        aside.querySelector('.summary-return-vessel').textContent = returnVessel.value;
      }
      const seatNote = aside.querySelector('.summary-seat-note span');
      if (seatNote && document.querySelector('#seatAvailability')) seatNote.textContent = document.querySelector('#seatAvailability').textContent;
    });
  };
  document.querySelectorAll('.booking-step').forEach(step => {
    if (step.querySelector('.booking-primary')) return;
    step.classList.add('booking-layout');
    const primary = document.createElement('div');
    primary.className = 'booking-primary';
    const aside = makeSummary(step.id === 'passengerStep');
    [...step.children].forEach(child => primary.append(child));
    step.append(primary, aside);
    if (step.id === 'tripStep') {
      aside.append(primary.querySelector('#continueTrip'), primary.querySelector('.secure-note'));
    }
    if (step.id === 'passengerStep') {
      const contactRow = primary.querySelector(':scope > .form-row');
      const firstPassenger = primary.querySelector('#travelerRows > .traveler-row, #travelerRows .traveler-dropdown-fields');
      if (contactRow && firstPassenger) {
        [...contactRow.children].forEach(field => {
          field.classList.add('passenger-contact-field');
          if (field.querySelector('[name="email"]')) field.classList.add('passenger-email-field');
          if (field.querySelector('[name="phone"]')) field.classList.add('passenger-phone-field');
          firstPassenger.append(field);
        });
        contactRow.remove();
      }
    }
  });
  form?.addEventListener('input', syncSummary);
  form?.addEventListener('change', syncSummary);
  syncSummary();

  if (!form) {
    document.querySelectorAll('[data-select-route]').forEach(button => button.addEventListener('click', () => {
      window.location.href = 'account.php?mode=register';
    }));
  }

  const tutorial = document.querySelector('#tutorialModal') || (() => {
  const dialog = document.createElement('dialog');
  dialog.className = 'modal tutorial-modal';
  dialog.id = 'tutorialModal';
  dialog.setAttribute('aria-labelledby', 'tutorialTitle');
  dialog.innerHTML = `
    <form method="dialog"><button class="modal-close" aria-label="Close">×</button></form>
    <div class="eyebrow dark">A QUICK WALKTHROUGH</div>
    <h2 id="tutorialTitle">How to book your trip</h2>
    <p class="modal-lead">Everything you need to cross with confidence.</p>
    <div class="video-frame"><video id="tutorialVideo" controls playsinline preload="metadata"></video></div>
    <div class="tutorial-steps"><span><b>01</b> Choose your route</span><span><b>02</b> Pick a date &amp; time</span><span><b>03</b> Add passenger details</span></div>
    <button class="primary-button modal-wide" id="tutorialBook" type="button">Got it, let’s book <span>→</span></button>`;
  const source = document.querySelector('[data-open-tutorial]')?.dataset.tutorialSrc || 'assets/tuts.mp4';
  dialog.querySelector('#tutorialVideo').src = source;
  document.body.append(dialog);
  return dialog;
})();
  document.querySelectorAll('[data-open-tutorial]').forEach(button => button.addEventListener('click', event => {
    event.preventDefault();
    if (!tutorial.open) tutorial.showModal();
  }));
  tutorial.querySelector('#tutorialBook').addEventListener('click', () => {
    tutorial.close();
    bookingRollTrigger?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
  const video = document.querySelector('#tutorialVideo');
  video?.addEventListener('error', () => {
    const frame = video.closest('.video-frame');
    video.hidden = true;
    let placeholder = frame.querySelector('.video-placeholder');
    if (!placeholder) {
      placeholder = document.createElement('div');
      placeholder.className = 'video-placeholder';
      placeholder.innerHTML = '<span class="big-play">!</span><strong>Video could not be played</strong><small>Check the video format. MP4 with H.264 video and AAC audio is widely supported.</small>';
      frame.append(placeholder);
    }
    placeholder.hidden = false;
  });
  tutorial.addEventListener('close', () => video?.pause());
document.addEventListener('click', event => {
  const trigger = event.target.closest('button, a');
  if (!trigger || trigger.matches('[data-open-tutorial]') || !/tutorial/i.test(trigger.textContent)) return;
  event.preventDefault();
  if (!tutorial.open) tutorial.showModal();
});
document.addEventListener('click', event => {
  const trigger = event.target.closest('[data-open-tutorial]');
  if (!trigger) return;
    if (trigger.hasAttribute('onclick')) return;

  event.preventDefault();
  if (!tutorial.open) tutorial.showModal();
}, true);
})();


// Travel Info: open card photos in an accessible in-page viewer.
(() => {
  const photoDialog = document.createElement("dialog");
  photoDialog.className = "travel-photo-dialog";
  photoDialog.setAttribute("aria-label", "Travel Info photo viewer");
  photoDialog.innerHTML = `<button class="travel-photo-close" type="button" aria-label="Close photo">×</button><img alt="">`;
  document.body.append(photoDialog);
  const photo = photoDialog.querySelector("img");
  let sourceLink = null;

  document.querySelectorAll(".travel-guide-photo").forEach(link => {
    link.addEventListener("click", event => {
      event.preventDefault();
      sourceLink = link;
      photo.src = link.href;
      photo.alt = link.querySelector("img")?.alt || "Travel Info photo";
      photoDialog.showModal();
    });
  });

  photoDialog.querySelector(".travel-photo-close").addEventListener("click", () => photoDialog.close());
  photoDialog.addEventListener("click", event => {
    if (event.target === photoDialog) photoDialog.close();
  });
  photoDialog.addEventListener("close", () => {
    sourceLink?.closest(".travel-guide-card")?.scrollIntoView({ behavior: "smooth", block: "center" });
    sourceLink?.focus({ preventScroll: true });
  });

  if (window.matchMedia("(hover: none)").matches) {
    document.querySelectorAll(".travel-guide-card").forEach(card => {
      card.addEventListener("click", event => {
        if (event.target.closest("a, button")) return;
        card.classList.toggle("is-touch-expanded");
      });
    });
  }
})();
