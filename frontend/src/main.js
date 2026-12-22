import { apiFetch, clearAuth, getStoredUser, getToken, saveAuth } from './api.js';

let currentUser = getStoredUser();

// DOM Elements
const loadingBar = document.getElementById('loading-bar');
const errorBox = document.getElementById('error-box');
const errorText = document.getElementById('error-text');
const successBox = document.getElementById('success-box');
const successText = document.getElementById('success-text');

const navWatchlist = document.getElementById('nav-watchlist');
const navStudio = document.getElementById('nav-studio');
const userBadge = document.getElementById('user-badge');
const btnShowLogin = document.getElementById('btn-show-login');
const btnShowRegister = document.getElementById('btn-show-register');
const btnLogout = document.getElementById('btn-logout');

function setLoading(isLoading) {
  loadingBar.classList.toggle('hidden', !isLoading);
}

function showError(msg) {
  errorText.textContent = msg;
  errorBox.classList.remove('hidden');
  successBox.classList.add('hidden');
}

function showSuccess(msg) {
  successText.textContent = msg;
  successBox.classList.remove('hidden');
  errorBox.classList.add('hidden');
}

function clearMessages() {
  errorBox.classList.add('hidden');
  successBox.classList.add('hidden');
}

document.getElementById('btn-close-error').onclick = () => errorBox.classList.add('hidden');
document.getElementById('btn-close-success').onclick = () => successBox.classList.add('hidden');

function switchView(viewName) {
  clearMessages();

  // Guard Creator Studio from non-creators
  if (viewName === 'studio' && currentUser?.role !== 'creator') {
    showError('Access denied. Creator Studio is only available to users with the creator role.');
    viewName = 'catalog';
  }

  document.querySelectorAll('.view').forEach((el) => el.classList.add('hidden'));
  document.getElementById(`view-${viewName}`).classList.remove('hidden');

  document.querySelectorAll('.nav-btn').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.view === viewName);
  });

  if (viewName === 'catalog') {
    loadCatalog();
    loadKitsuList('anime', 'kitsu-anime-grid');
    loadKitsuList('manga', 'kitsu-manga-grid');
  }
  if (viewName === 'watchlist') loadWatchlist();
  if (viewName === 'studio') loadCreatorStudio();
}

function updateAuthUI() {
  const loggedIn = Boolean(getToken() && currentUser);
  const isCreator = loggedIn && currentUser.role === 'creator';

  navWatchlist.classList.toggle('hidden', !loggedIn);
  navStudio.classList.toggle('hidden', !isCreator);
  btnShowLogin.classList.toggle('hidden', loggedIn);
  btnShowRegister.classList.toggle('hidden', loggedIn);
  btnLogout.classList.toggle('hidden', !loggedIn);

  if (loggedIn) {
    userBadge.textContent = `${currentUser.name} (${currentUser.role})`;
    userBadge.classList.remove('hidden');
  } else {
    userBadge.classList.add('hidden');
  }
}

// Navigation Events
document.querySelectorAll('.nav-btn').forEach((btn) => {
  btn.addEventListener('click', () => switchView(btn.dataset.view));
});
btnShowLogin.addEventListener('click', () => switchView('login'));
btnShowRegister.addEventListener('click', () => switchView('register'));

// 1. Login
document.getElementById('login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const submitBtn = form.querySelector('button[type="submit"]');
  submitBtn.disabled = true;
  setLoading(true);
  clearMessages();

  try {
    const payload = {
      email: form.email.value.trim(),
      password: form.password.value,
    };
    const res = await apiFetch('/login', {
      method: 'POST',
      body: JSON.stringify(payload),
    });

    saveAuth(res.access_token, res.user);
    currentUser = res.user;
    updateAuthUI();
    form.reset();
    showSuccess(`Welcome back, ${currentUser.name}!`);
    switchView(currentUser.role === 'creator' ? 'studio' : 'catalog');
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
    submitBtn.disabled = false;
  }
});

// 2. Register
document.getElementById('register-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const submitBtn = form.querySelector('button[type="submit"]');
  submitBtn.disabled = true;
  setLoading(true);
  clearMessages();

  try {
    const payload = {
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      password: form.password.value,
      role: form.role.value,
      membership: form.membership.value,
    };
    const res = await apiFetch('/register', {
      method: 'POST',
      body: JSON.stringify(payload),
    });

    saveAuth(res.access_token, res.user);
    currentUser = res.user;
    updateAuthUI();
    form.reset();
    showSuccess(`Registered as ${currentUser.name} (${currentUser.role})!`);
    switchView(currentUser.role === 'creator' ? 'studio' : 'catalog');
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
    submitBtn.disabled = false;
  }
});

// 3. Logout
btnLogout.addEventListener('click', async () => {
  setLoading(true);
  clearMessages();
  try {
    await apiFetch('/logout', { method: 'POST' });
  } catch {
    // Even if token already expired, clear local auth state
  } finally {
    clearAuth();
    currentUser = null;
    updateAuthUI();
    setLoading(false);
    showSuccess('Logged out successfully.');
    switchView('catalog');
  }
});

// 4. Public Catalog
async function loadCatalog() {
  const grid = document.getElementById('catalog-grid');
  const search = document.getElementById('search-input').value.trim();
  const type = document.getElementById('type-filter').value;

  const params = new URLSearchParams();
  if (search) params.set('search', search);
  if (type) params.set('type', type);
  const query = params.toString() ? `?${params.toString()}` : '';

  setLoading(true);
  try {
    const res = await apiFetch(`/media${query}`);
    const items = res.data || [];

    if (!items.length) {
      grid.innerHTML = '<p class="hint">No media found.</p>';
      return;
    }

    grid.innerHTML = items
      .map(
        (m) => `
      <div class="card media-card">
        ${
          m.cover_url
            ? `<img src="${m.cover_url}" alt="${m.title}" class="cover-img" />`
            : `<div class="cover-placeholder">No Cover Image</div>`
        }
        <div>
          <span class="badge">${m.type}</span>
          <span class="badge">${m.genre}</span>
        </div>
        <h3>${m.title} (${m.year})</h3>
        <p class="hint">Rating: ${m.rating}/10 &bull; ${m.status || 'N/A'}</p>
        ${
          m.cover_url
            ? `<a href="${m.cover_url}" target="_blank" class="cover-link">Open Cover URL</a>`
            : ''
        }
        ${
          currentUser
            ? `<div class="card-actions">
                <button class="btn btn-primary btn-sm" onclick="window.addToWatchlist(${m.id})">+ Watchlist</button>
              </div>`
            : ''
        }
      </div>`
      )
      .join('');
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
  }
}

document.getElementById('btn-search').addEventListener('click', loadCatalog);

async function loadKitsuList(type, gridId) {
  const grid = document.getElementById(gridId);
  grid.innerHTML = `<p class="hint">Loading ${type} list from Kitsu API...</p>`;

  try {
    const response = await fetch(`https://kitsu.io/api/edge/${type}?page[limit]=8`, {
      headers: { Accept: 'application/vnd.api+json' },
    });
    if (!response.ok) {
      throw new Error(`Failed to fetch Kitsu ${type} (${response.status})`);
    }
    const json = await response.json();
    const items = json.data || [];

    if (!items.length) {
      grid.innerHTML = `<p class="hint">No ${type} found.</p>`;
      return;
    }

    grid.innerHTML = items
      .map((item) => {
        const attr = item.attributes || {};
        const title = attr.canonicalTitle || attr.titles?.en || 'Untitled';
        const poster = attr.posterImage?.medium || attr.posterImage?.small || '';
        const rating = attr.averageRating
          ? `${(parseFloat(attr.averageRating) / 10).toFixed(1)}/10`
          : 'N/A';
        const year = attr.startDate ? attr.startDate.slice(0, 4) : '-';
        const subtype = attr.subtype || type;
        const status = attr.status || 'N/A';

        return `
      <div class="card media-card">
        ${
          poster
            ? `<img src="${poster}" alt="${title}" class="cover-img" />`
            : `<div class="cover-placeholder">No Cover Image</div>`
        }
        <div>
          <span class="badge">${subtype}</span>
          <span class="badge">${status}</span>
        </div>
        <h3>${title} (${year})</h3>
        <p class="hint">Rating: ${rating}</p>
      </div>`;
      })
      .join('');
  } catch (err) {
    grid.innerHTML = `<p class="hint">Error loading ${type}: ${err.message}</p>`;
  }
}

window.addToWatchlist = async (mediaId) => {
  setLoading(true);
  clearMessages();
  try {
    const res = await apiFetch('/collection', {
      method: 'POST',
      body: JSON.stringify({ media_id: mediaId }),
    });
    showSuccess(res.message || 'Added to watchlist.');
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
  }
};

// 5. Watchlist
async function loadWatchlist() {
  const grid = document.getElementById('watchlist-grid');
  setLoading(true);
  try {
    const res = await apiFetch('/collection');
    const items = res.data || [];

    if (!items.length) {
      grid.innerHTML = '<p class="hint">Your watchlist is empty.</p>';
      return;
    }

    grid.innerHTML = items
      .map(
        (m) => `
      <div class="card media-card">
        ${
          m.cover_url
            ? `<img src="${m.cover_url}" alt="${m.title}" class="cover-img" />`
            : `<div class="cover-placeholder">No Cover Image</div>`
        }
        <h3>${m.title}</h3>
        <p class="hint">${m.type} &bull; ${m.genre} &bull; ${m.rating}/10</p>
        <div class="card-actions">
          <button class="btn btn-danger btn-sm" onclick="window.removeFromWatchlist(${m.id})">Remove</button>
        </div>
      </div>`
      )
      .join('');
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
  }
}

window.removeFromWatchlist = async (mediaId) => {
  setLoading(true);
  clearMessages();
  try {
    const res = await apiFetch(`/collection/${mediaId}`, { method: 'DELETE' });
    showSuccess(res.message || 'Removed from watchlist.');
    loadWatchlist();
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
  }
};

// 6. Creator Studio (Role: creator)
async function loadCreatorStudio() {
  const grid = document.getElementById('studio-grid');
  const stats = document.getElementById('studio-stats');
  setLoading(true);
  try {
    const res = await apiFetch('/creator/studio/media');
    const items = res.data || [];
    if (res.studio) {
      stats.textContent = `Total: ${res.studio.total_created} | With Cover: ${res.studio.with_cover_count}`;
    }

    if (!items.length) {
      grid.innerHTML = '<p class="hint">You have not published any media yet.</p>';
      return;
    }

    grid.innerHTML = items
      .map(
        (m) => `
      <div class="card media-card">
        ${
          m.cover_url
            ? `<img src="${m.cover_url}" alt="${m.title}" class="cover-img" />`
            : `<div class="cover-placeholder">No Cover Image</div>`
        }
        <h3>${m.title} (${m.year})</h3>
        <p class="hint">${m.type} &bull; ${m.genre} &bull; ${m.rating}/10</p>
        ${
          m.cover_url
            ? `<a href="${m.cover_url}" target="_blank" class="cover-link">${m.cover_url}</a>`
            : ''
        }
        <form class="upload-inline" onsubmit="window.uploadCover(event, ${m.id})">
          <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" required />
          <div class="card-actions">
            <button type="submit" class="btn btn-primary btn-sm">Upload Cover</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="window.deleteStudioMedia(${m.id})">Delete</button>
          </div>
        </form>
      </div>`
      )
      .join('');
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
  }
}

document.getElementById('studio-create-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const submitBtn = form.querySelector('button[type="submit"]');
  submitBtn.disabled = true;
  setLoading(true);
  clearMessages();

  try {
    const formData = new FormData(form);
    if (!form.cover_image.files.length) {
      formData.delete('cover_image');
    }

    const res = await apiFetch('/creator/studio/media', {
      method: 'POST',
      body: formData,
    });

    form.reset();
    showSuccess(res.message || 'Media published!');
    loadCreatorStudio();
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
    submitBtn.disabled = false;
  }
});

window.uploadCover = async (e, mediaId) => {
  e.preventDefault();
  const form = e.target;
  const submitBtn = form.querySelector('button[type="submit"]');
  submitBtn.disabled = true;
  setLoading(true);
  clearMessages();

  try {
    const formData = new FormData(form);
    const res = await apiFetch(`/creator/studio/media/${mediaId}/cover`, {
      method: 'POST',
      body: formData,
    });
    showSuccess(`${res.message} URL: ${res.cover_url}`);
    loadCreatorStudio();
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
    submitBtn.disabled = false;
  }
};

window.deleteStudioMedia = async (mediaId) => {
  setLoading(true);
  clearMessages();
  try {
    const res = await apiFetch(`/creator/studio/media/${mediaId}`, { method: 'DELETE' });
    showSuccess(res.message || 'Media deleted.');
    loadCreatorStudio();
  } catch (err) {
    showError(err.message);
  } finally {
    setLoading(false);
  }
};

// Initial load
updateAuthUI();
loadCatalog();
loadKitsuList('anime', 'kitsu-anime-grid');
loadKitsuList('manga', 'kitsu-manga-grid');
