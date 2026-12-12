const filters = Array.from(document.querySelectorAll('.filter'));
const cardList = document.querySelector('#candidateCards');
const cardTemplate = document.querySelector('#candidateCardTemplate');
const search = document.querySelector('#candidateSearch');
const storyStatus = document.querySelector('#storyStatus');
const categoryNames = Object.fromEntries(filters.map((button) => [button.dataset.filter, button.textContent]));
const avatarStyles = ['avatar-four', 'avatar-three', 'avatar-two', 'avatar-one'];
let cards = [];
let storiesLoaded = false;
let activeFilter = 'all';

function updateCards() {
  if (!storiesLoaded) return;

  const term = search.value.trim().toLowerCase();
  let visible = 0;
  cards.forEach((card) => {
    const categoryMatch = activeFilter === 'all' || card.dataset.category === activeFilter;
    const searchMatch = !term || card.dataset.search.includes(term);
    card.hidden = !(categoryMatch && searchMatch);
    if (!card.hidden) visible += 1;
  });
  storyStatus.textContent = cards.length ? 'No matching candidate found.' : 'No success stories are available yet.';
  storyStatus.hidden = visible !== 0;
}

function renderCard(story) {
  const card = cardTemplate.content.firstElementChild.cloneNode(true);
  card.dataset.category = story.category;
  card.dataset.search = [story.candidate_name, story.location, story.job_role, story.reference_code,
    categoryNames[story.category]].join(' ').toLowerCase();

  const reference = card.querySelector('.ref');
  reference.textContent = `★ REF: ${story.reference_code}`;
  reference.title = story.reference_code;
  const isVerified = Number(story.is_verified) === 1;
  card.querySelector('.verified').hidden = !isVerified;

  const avatar = card.querySelector('.avatar');
  avatar.classList.add(avatarStyles[(Number(story.id) - 1) % avatarStyles.length]);
  const initials = avatar.querySelector('span');
  initials.textContent = story.candidate_name.trim().split(/\s+/).slice(0, 2)
    .map((word) => Array.from(word)[0]).join('').toUpperCase();
  avatar.querySelector('i').hidden = !isVerified;

  if (Number(story.has_photo) === 1) {
    const photo = document.createElement('img');
    photo.className = 'avatar-photo';
    photo.alt = '';
    photo.loading = 'lazy';
    photo.addEventListener('load', () => {
      initials.hidden = true;
      photo.classList.add('is-loaded');
    }, { once: true });
    photo.src = `./api/get-success-story-photo.php?id=${Number(story.id)}`;
    avatar.prepend(photo);
  }

  card.querySelector('.role').textContent = `✈  ${story.job_role}`;
  card.querySelector('h3').textContent = story.candidate_name.toUpperCase();
  card.querySelector('.candidate-location').textContent = story.location;
  card.querySelector('.training-date').textContent = story.training_date.split('-').reverse().join(' / ');

  const appointment = card.querySelector('.appointment-status');
  appointment.textContent = story.appointment_status;
  appointment.classList.toggle('confirmed', story.appointment_status.toLowerCase() === 'offer confirmed');

  const quote = card.querySelector('.quote');
  quote.hidden = !story.quote;
  quote.textContent = story.quote ? `“${story.quote}”` : '';

  if (/^https?:\/\//i.test(story.notice_url)) {
    const notice = card.querySelector('.notice');
    notice.href = story.notice_url;
    notice.hidden = false;
  }

  return card;
}

async function loadSuccessStories() {
  try {
    const response = await fetch('./api/get-success-stories.php');
    if (!response.ok) throw new Error('Success stories request failed.');

    const result = await response.json();
    if (result.status !== 'success' || !Array.isArray(result.data)) throw new Error('Invalid success stories response.');

    cards = result.data.map(renderCard);
    cardList.replaceChildren(...cards);
    storiesLoaded = true;
    updateCards();
  } catch (error) {
    storyStatus.textContent = 'Success stories could not be loaded. Please refresh to try again.';
  }
}

filters.forEach((button) => button.addEventListener('click', () => {
  filters.forEach((item) => {
    item.classList.toggle('active', item === button);
    item.setAttribute('aria-pressed', String(item === button));
  });
  activeFilter = button.dataset.filter;
  updateCards();
}));

search.addEventListener('input', updateCards);
loadSuccessStories();
