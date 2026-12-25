(function () {
  let selection;
  try {
    selection = JSON.parse(sessionStorage.getItem('booking-test-flight'));
  } catch {
    selection = null;
  }
  const hasSelection = Number.isInteger(selection?.adults) && selection.adults >= 1 && selection.adults <= 9
    && Number.isInteger(selection.children) && selection.children >= 0 && selection.adults + selection.children <= 10
    && Array.isArray(selection.legs)
    && selection.legs.length > 0 && selection.legs.every(Array.isArray);
  if (!hasSelection || typeof selection.results !== 'string' || !selection.results.startsWith('?')) return;
  const search = new URLSearchParams(selection.results);
  const origin = search.get('from');
  const destination = search.get('to');
  if (!/^[A-Z]{3}$/.test(origin || '') || !/^[A-Z]{3}$/.test(destination || '')
    || origin === destination || !search.get('depart')) return;

  const back = document.getElementById('booking-back');
  back.href = './flight-results.php?' + search.toString();
  back.textContent = '← Back to results';
  document.getElementById('booking-no-selection').hidden = true;
  document.getElementById('booking-selection').hidden = false;

  const itinerary = document.getElementById('booking-itinerary');
  selection.legs.forEach((details) => {
    const leg = document.createElement('div');
    leg.className = 'flight-leg';
    details.forEach((detail, index) => {
      const text = document.createElement(index === 1 ? 'strong' : 'span');
      text.textContent = detail;
      if (index === 0) text.className = 'leg-type';
      leg.append(text);
    });
    itinerary.append(leg);
  });
  const adultCount = document.getElementById('booking-adults');
  const childCount = document.getElementById('booking-children');
  for (let number = 0; number <= 9; number += 1) {
    if (number > 0) adultCount.add(new Option(String(number), String(number)));
    childCount.add(new Option(String(number), String(number)));
  }
  adultCount.value = String(selection.adults);
  childCount.value = String(selection.children);
  const travelers = document.getElementById('booking-travelers');
  const travelerFields = document.getElementById('booking-traveler-fields');
  const message = document.getElementById('booking-message');
  const bookingForm = document.getElementById('booking-form');
  const submitButton = bookingForm.querySelector('[type="submit"]');
  const downloadButton = document.getElementById('booking-download-pdf');
  const processButton = document.getElementById('booking-process');
  const confirmation = document.getElementById('booking-confirmation');
  const confirmationReference = document.getElementById('confirmation-reference');
  const confirmationDetails = document.getElementById('confirmation-details');
  const bookingSelection = document.getElementById('booking-selection');
  const bookingHeroTitle = document.getElementById('booking-hero-title');
  const bookingHeroDescription = document.getElementById('booking-hero-description');
  const bookingProgress = document.querySelector('.booking-progress');
  const couponCode = document.getElementById('booking-coupon-code');
  const applyCouponButton = document.getElementById('booking-apply-coupon');
  const couponMessage = document.getElementById('booking-coupon-message');
  const travelerCountSection = bookingSelection.querySelector('.booking-main-column > .booking-card');
  const bookingSidebar = bookingSelection.querySelector('.booking-sidebar');
  const actionRow = bookingForm.querySelector('.booking-action-row');
  const printNote = bookingForm.querySelector('.booking-print-note');
  const startingFare = /^₹([0-9,]+\.[0-9]{2})$/.exec(selection.fare);
  const initialFare = startingFare ? startingFare[1].replaceAll(',', '') : null;
  const initialPassengers = selection.adults + selection.children;
  const rupees = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: 2 });
  const summaryStorageKey = 'booking-test-summary';
  let lastPayload = '';
  let requestToken = '';
  let currentFarePaise = null;
  let couponApplied = false;
  let isSubmitting = false;

  function enableFields(container) {
    container.inert = false;
    container.querySelectorAll('[inert]').forEach((element) => {
      element.inert = false;
    });
    container.querySelectorAll('fieldset').forEach((fieldset) => {
      fieldset.disabled = false;
    });
    container.querySelectorAll('input, select, textarea').forEach((field) => {
      field.disabled = false;
      if ('readOnly' in field) field.readOnly = false;
    });
  }

  function readPreferences(passenger) {
    return Object.fromEntries(Array.from(passenger.querySelectorAll('[data-preference]'),
      (field) => [field.dataset.preference, field.value]));
  }

  function readPassengerFields(passenger) {
    return Object.fromEntries(Array.from(passenger.querySelectorAll('[name]'),
      (field) => [field.name, field.value]));
  }

  function displayDate(value) {
    if (!value) return 'Not provided';
    const [year, month, day] = value.split('-').map(Number);
    return new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
      .format(new Date(year, month - 1, day));
  }

  function addConfirmationSection(title, entries) {
    const section = document.createElement('section');
    section.className = 'confirmation-section';
    const heading = document.createElement('h3');
    heading.textContent = title;
    section.append(heading);
    const list = document.createElement('dl');
    entries.forEach(([label, value]) => {
      const row = document.createElement('div');
      const term = document.createElement('dt');
      term.textContent = label;
      const detail = document.createElement('dd');
      detail.textContent = value || 'Not provided';
      row.append(term, detail);
      list.append(row);
    });
    section.append(list);
    confirmationDetails.append(section);
  }

  function showConfirmation(id, payload) {
    confirmationReference.textContent = `#${id}`;
    confirmationDetails.replaceChildren();
    addConfirmationSection('Flight details', [
      ['Route', `${origin} → ${destination}`],
      ['Departure', displayDate(payload.departure)],
      ['Return', displayDate(payload.returnDate)],
      ...selection.legs.map((leg) => [leg[0] || 'Flight', leg.slice(1).join(' · ')]),
      ['Travellers', `${payload.adults} adult${payload.adults === 1 ? '' : 's'}${payload.children ? `, ${payload.children} child${payload.children === 1 ? '' : 'ren'}` : ''}`],
      ['Estimated total', document.getElementById('booking-total').textContent],
    ]);

    const passengerRows = [];
    payload.passengers.forEach((passenger, index) => {
      const type = index < payload.adults ? 'Adult' : 'Child';
      passengerRows.push(
        [`Passenger ${index + 1} (${type})`, `${passenger.title} ${passenger.firstName} ${passenger.lastName}`],
        ['Date of birth', displayDate(passenger.dateOfBirth)],
        ['Gender', passenger.gender || 'Not provided'],
        ['Nationality', passenger.nationality || 'Not provided'],
        ['Frequent flyer number', passenger.frequentFlyerNumber || 'Not provided'],
      );
    });
    addConfirmationSection('Passenger details', passengerRows);
    addConfirmationSection('Contact details', [
      ['Email', payload.contact.email],
      ['Phone', `${payload.contact.countryCode} ${payload.contact.mobile}`],
    ]);
    addConfirmationSection('Travel preferences', payload.preferences.flatMap((preferences, index) => [
      [`Passenger ${index + 1} · Seat`, preferences.seat],
      [`Passenger ${index + 1} · Meal`, preferences.meal],
      [`Passenger ${index + 1} · Additional baggage`, `${preferences.baggage} kg`],
      [`Passenger ${index + 1} · Special assistance`, preferences.assistance],
    ]));
    confirmation.hidden = false;
    downloadButton.disabled = false;
    const steps = document.querySelectorAll('.booking-step');
    steps[0]?.classList.add('is-complete');
    steps[0]?.classList.remove('is-active');
    steps[1]?.classList.add('is-complete');
    steps[1]?.classList.remove('is-active');
    steps[2]?.classList.add('is-active');
    const paymentLabel = steps[2]?.querySelector('strong');
    if (paymentLabel) paymentLabel.textContent = 'Demo · No payment';
  }

  function showSummaryPage(canRestoreSummary = true) {
    document.body.classList.add('booking-summary-page');
    document.title = 'Demo request summary';
    bookingHeroTitle.textContent = 'Request summary';
    bookingHeroDescription.textContent = 'Your demo request is saved. Continue to demo payment details or print this summary as a PDF.';
    const amount = `${Math.floor(currentFarePaise / 100)}.${String(currentFarePaise % 100).padStart(2, '0')}`;
    processButton.href = `./payment-link.php?demo=1&amount=${encodeURIComponent(amount)}`;
    bookingProgress.hidden = true;
    travelerCountSection.hidden = true;
    bookingSidebar.hidden = true;
    Array.from(bookingForm.children).forEach((element) => {
      if (element !== actionRow && element !== printNote && element !== confirmation) element.hidden = true;
    });
    submitButton.hidden = true;
    processButton.hidden = !canRestoreSummary;
    printNote.hidden = false;
    message.hidden = true;
    window.scrollTo(0, 0);
  }

  function restoreSummaryPage() {
    if (new URLSearchParams(window.location.search).get('summary') !== '1') return;
    const storedSummary = sessionStorage.getItem(summaryStorageKey);
    if (!storedSummary) {
      message.textContent = 'The saved summary is unavailable in this browser session.';
      message.hidden = false;
      return;
    }

    let summary;
    try {
      summary = JSON.parse(storedSummary);
    } catch {
      sessionStorage.removeItem(summaryStorageKey);
      message.textContent = 'The saved summary could not be restored. Submit the request again.';
      message.hidden = false;
      return;
    }
    if (!summary || !Number.isInteger(summary.id) || !summary.payload
      || !Array.isArray(summary.payload.passengers) || !Array.isArray(summary.payload.preferences)
      || !summary.payload.contact || typeof summary.payload.contact !== 'object') {
      sessionStorage.removeItem(summaryStorageKey);
      message.textContent = 'The saved summary is invalid. Submit the request again.';
      message.hidden = false;
      return;
    }

    showConfirmation(summary.id, summary.payload);
    showSummaryPage();
  }

  downloadButton.addEventListener('click', () => window.print());

  enableFields(document.getElementById('booking-selection'));

  function updatePassengers() {
    const adults = Number(adultCount.value);
    const maxChildren = 10 - adults;
    if (Number(childCount.value) > maxChildren) childCount.value = String(maxChildren);
    Array.from(childCount.options).forEach((option) => {
      option.disabled = Number(option.value) > maxChildren;
    });
    const children = Number(childCount.value);
    const prior = { adult: [], child: [] };
    Array.from(travelers.children).forEach((passenger) => {
      prior[passenger.dataset.passengerType].push({
        fields: readPassengerFields(passenger),
        preferences: readPreferences(passenger),
      });
    });

    travelers.replaceChildren();
    for (let index = 1; index <= adults + children; index += 1) {
      const child = index > adults;
      const traveler = travelerFields.content.cloneNode(true);
      traveler.firstElementChild.dataset.passengerType = child ? 'child' : 'adult';
      traveler.querySelector('legend').textContent = `Passenger ${index} · ${child ? 'Child' : 'Adult'}`;
      const previous = child ? prior.child[index - adults - 1] : prior.adult[index - 1];
      traveler.querySelectorAll('[name]').forEach((field) => {
        if (previous && Object.hasOwn(previous.fields, field.name)) field.value = previous.fields[field.name];
      });
      traveler.querySelectorAll('[data-preference]').forEach((field) => {
        if (previous && Object.hasOwn(previous.preferences, field.dataset.preference)) {
          field.value = previous.preferences[field.dataset.preference];
        }
      });
      traveler.querySelectorAll('select[name="title"], input[name="first-name"], input[name="last-name"]').forEach((field) => {
        field.required = true;
      });
      enableFields(traveler);
      travelers.append(traveler);
    }
    const scaledPaise = initialFare === null ? null
      : Math.round(Number(initialFare.replace('.', '')) * (adults + children) / initialPassengers);
    currentFarePaise = scaledPaise === null ? null : (couponApplied ? Math.round(scaledPaise * 0.8) : scaledPaise);
    const formattedFare = scaledPaise === null ? 'INR fare unavailable' : rupees.format(scaledPaise / 100);
    document.getElementById('booking-fare').textContent = formattedFare;
    document.getElementById('booking-total').textContent = currentFarePaise === null ? 'INR fare unavailable' : rupees.format(currentFarePaise / 100);
    document.getElementById('booking-passengers').textContent =
      `${adults} ${adults === 1 ? 'adult' : 'adults'}${children ? `, ${children} ${children === 1 ? 'child' : 'children'}` : ''}`;
    message.hidden = true;
  }
  adultCount.addEventListener('change', updatePassengers);
  childCount.addEventListener('change', updatePassengers);
  applyCouponButton.addEventListener('click', () => {
    const valid = couponCode.value.trim().toUpperCase() === 'NEW20';
    couponApplied = valid;
    couponMessage.textContent = valid ? 'Coupon applied: 20% off.' : 'Invalid coupon code.';
    couponMessage.className = `booking-coupon-message ${valid ? 'is-success' : 'is-error'}`;
    couponMessage.hidden = false;
    if (valid) couponCode.value = 'NEW20';
    updatePassengers();
  });
  bookingForm.addEventListener('change', () => {
    if (isSubmitting) return;
    message.hidden = true;
    submitButton.disabled = false;
  });
  updatePassengers();
  restoreSummaryPage();
  bookingForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (currentFarePaise === null || currentFarePaise <= 0) {
      message.textContent = 'The fare is unavailable. Choose a flight with a valid fare and try again.';
      message.hidden = false;
      message.focus();
      return;
    }
    const payload = {
      origin,
      destination,
      departure: search.get('depart'),
      returnDate: search.get('return'),
      adults: Number(adultCount.value),
      children: Number(childCount.value),
      initialFare,
      initialPassengers,
      contact: {
        email: bookingForm.elements.email.value.trim(),
        countryCode: bookingForm.elements['country-code'].value,
        mobile: bookingForm.elements.mobile.value,
      },
      passengers: Array.from(travelers.children, (passenger) => {
        const fields = readPassengerFields(passenger);
        return {
          title: fields.title,
          firstName: fields['first-name'].trim(),
          lastName: fields['last-name'].trim(),
          dateOfBirth: fields.dob || null,
          gender: fields.gender || null,
          nationality: fields.nationality.trim(),
          frequentFlyerNumber: fields['frequent-flyer-number'].trim(),
        };
      }),
      preferences: Array.from(travelers.children, readPreferences),
    };
    const serialized = JSON.stringify(payload);
    if (serialized !== lastPayload) {
      requestToken = Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
      lastPayload = serialized;
    }

    submitButton.disabled = true;
    isSubmitting = true;
    message.hidden = true;
    try {
      const response = await fetch('./api/save-booking-test.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...payload, token: requestToken }),
      });
      const result = await response.json();
      if (!response.ok || !Number.isInteger(result.id)) throw new Error(result.message || 'The  request could not be saved.');
      message.textContent = `Demo request #${result.id} saved. No payment has been processed.`;
      let canRestoreSummary = true;
      try {
        sessionStorage.setItem(summaryStorageKey, JSON.stringify({ id: result.id, payload }));
      } catch {
        canRestoreSummary = false;
      }
      showConfirmation(result.id, payload);
      showSummaryPage(canRestoreSummary);
      if (!canRestoreSummary) {
        message.textContent = 'The demo request was saved, but this browser cannot preserve it for return navigation. Print or save the PDF before continuing.';
        message.hidden = false;
      }
    } catch (error) {
      message.textContent = error.message || 'The  request could not be saved. Please try again.';
      submitButton.disabled = false;
    } finally {
      isSubmitting = false;
      if (confirmation.hidden) {
        message.hidden = false;
        message.focus();
      }
    }
  });
})();
