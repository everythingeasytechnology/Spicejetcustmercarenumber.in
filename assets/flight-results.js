const flightList = document.querySelector('.flight-list');
const filters = document.getElementById('flight-filters');
const sort = document.getElementById('flight-sort');
const count = document.getElementById('flight-count');
const empty = document.getElementById('flight-no-matches');
const reset = document.getElementById('flight-reset');

const cards = Array.from(flightList.children, (element, index) => {
  const metric = (key) => element.dataset[key] === '' ? null : Number(element.dataset[key]);
  return {
    element,
    index,
    airlines: JSON.parse(element.dataset.airlines).filter(Boolean),
    price: metric('price'),
    stops: metric('stops'),
    duration: metric('duration'),
    departure: metric('departure'),
  };
});

const airlines = [...new Set(cards.flatMap((card) => card.airlines))].sort((a, b) => a.localeCompare(b));
const airlineFilter = filters.elements.airline;
airlines.forEach((airline) => airlineFilter.add(new Option(airline, airline)));
airlineFilter.disabled = airlines.length === 0;

function updateFlightResults() {
  const { stops, airline, departure, budget } = filters.elements;
  let shown = 0;
  const sorted = [...cards];
  if (sort.value !== 'recommended') {
    const key = sort.value;
    sorted.sort((a, b) => ((a[key] ?? Infinity) - (b[key] ?? Infinity)) || a.index - b.index);
  }

  sorted.forEach((card) => {
    const matchesStops = stops.value === '' || (card.stops !== null &&
      (stops.value === '2+' ? card.stops >= 2 : card.stops <= Number(stops.value)));
    const matchesAirline = !airline.value || card.airlines.includes(airline.value);
    const matchesTime = departure.value === '' || (card.departure !== null &&
      Math.floor(card.departure / 360) === Number(departure.value));
    const matchesBudget = budget.value === '' || (card.price !== null && card.price <= budget.valueAsNumber);
    const visible = matchesStops && matchesAirline && matchesTime && matchesBudget;
    card.element.hidden = !visible;
    if (visible) shown += 1;
    flightList.append(card.element);
  });

  count.textContent = `${shown} of ${cards.length} ${cards.length === 1 ? 'flight' : 'flights'} shown`;
  empty.hidden = shown !== 0;
}

filters.addEventListener('change', updateFlightResults);
filters.elements.budget.addEventListener('input', updateFlightResults);
filters.addEventListener('submit', (event) => event.preventDefault());
sort.addEventListener('change', updateFlightResults);
reset.addEventListener('click', () => {
  filters.reset();
  sort.value = 'recommended';
  updateFlightResults();
});

flightList.addEventListener('click', (event) => {
  const link = event.target.closest('.flight-book');
  if (!link) return;

  const card = link.closest('.flight-card');
  const selection = {
    adults: Number(flightList.dataset.adults),
    children: Number(flightList.dataset.children),
    fare: card.querySelector('.flight-fare strong').textContent.trim(),
    legs: Array.from(card.querySelectorAll('[data-booking-leg]'), (leg) => JSON.parse(leg.dataset.bookingLeg)),
    results: window.location.search,
  };
  try {
    sessionStorage.setItem('booking-test-flight', JSON.stringify(selection));
  } catch (error) {
    event.preventDefault();
    alert('The browser could not open this flight in the booking test.');
  }
});
