/* =============================================================
   ClassHub – Main Application JavaScript
   All AJAX, UI interactions, calendar, notifications, search
   ============================================================= */

'use strict';

// ── UTILITY ─────────────────────────────────────────────────

const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

function toast(message, type = 'info', duration = 3500) {
  const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
  const el = document.createElement('div');
  el.className = `toast-item ${type}`;
  el.innerHTML = `<i class="bi ${icons[type] || icons.info} toast-icon"></i><span>${message}</span>`;
  document.getElementById('toastContainer').appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transform = 'translateX(20px)'; el.style.transition = '.3s'; setTimeout(() => el.remove(), 300); }, duration);
}

async function ajaxPost(url, data = {}) {
  data.csrf_token = CSRF_TOKEN;
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(data)
  });
  return res.json();
}

async function ajaxGet(url, params = {}) {
  params._ajax = 1;
  const query = new URLSearchParams(params).toString();
  const res = await fetch(`${url}${query ? '?' + query : ''}`, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  });
  return res.json();
}

// Debounce
function debounce(fn, ms = 300) {
  let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

// Format relative time
function timeAgo(dateStr) {
  const diff = (Date.now() - new Date(dateStr)) / 1000;
  if (diff < 60) return 'just now';
  if (diff < 3600) return `${Math.floor(diff/60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff/3600)}h ago`;
  return `${Math.floor(diff/86400)}d ago`;
}

// ── SIDEBAR ─────────────────────────────────────────────────

const sidebar    = document.getElementById('sidebar');
const overlay    = document.getElementById('sidebarOverlay');
const toggleBtn  = document.getElementById('sidebarToggle');

if (toggleBtn) {
  toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    overlay.classList.toggle('open');
  });
}

if (overlay) {
  overlay.addEventListener('click', () => {
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
  });
}

// ── NOTIFICATIONS ────────────────────────────────────────────

const notifBtn      = document.getElementById('notifBtn');
const notifDropdown = document.getElementById('notifDropdown');
const notifBadge    = document.getElementById('notifBadge');
const notifList     = document.getElementById('notifList');
const markAllRead   = document.getElementById('markAllRead');

let notifOpen = false;

async function loadNotifications() {
  try {
    const data = await ajaxGet(`${APP_URL}/api/notifications.php`);
    if (!data.notifications) return;

    const count = data.unread;
    notifBadge.style.display = count > 0 ? 'block' : 'none';

    if (data.notifications.length === 0) {
      notifList.innerHTML = `<div class="notif-empty"><i class="bi bi-bell-slash"></i><p>No notifications yet</p></div>`;
      return;
    }

    const typeIcon = { assignment: 'bi-clipboard2-check', announcement: 'bi-megaphone', submission: 'bi-upload', grade: 'bi-star', group: 'bi-people' };

    notifList.innerHTML = data.notifications.map(n => `
      <div class="notif-item ${n.is_read == 0 ? 'unread' : ''}" data-id="${n.notification_id}" data-link="${n.link || ''}">
        <div class="notif-item-icon"><i class="bi ${typeIcon[n.type] || 'bi-bell'}"></i></div>
        <div class="notif-item-body">
          <div class="notif-item-title">${n.title}</div>
          <div class="notif-item-msg">${n.message}</div>
          <div class="notif-item-time">${timeAgo(n.created_at)}</div>
        </div>
      </div>
    `).join('');

    $$('.notif-item', notifList).forEach(el => {
      el.addEventListener('click', () => {
        const link = el.dataset.link;
        if (link) window.location.href = link;
      });
    });
  } catch {}
}

if (notifBtn) {
  notifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    notifOpen = !notifOpen;
    notifDropdown.classList.toggle('open', notifOpen);
    if (notifOpen) loadNotifications();
  });
}

if (markAllRead) {
  markAllRead.addEventListener('click', async () => {
    await ajaxPost(`${APP_URL}/api/notifications.php`, { action: 'mark_read' });
    notifBadge.style.display = 'none';
    $$('.notif-item.unread', notifList).forEach(el => el.classList.remove('unread'));
  });
}

document.addEventListener('click', (e) => {
  if (notifOpen && notifBtn && !notifBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
    notifOpen = false;
    notifDropdown.classList.remove('open');
  }
});

// Poll notifications every 60s
setInterval(loadNotifications, 60000);
loadNotifications();

// ── CALENDAR WIDGET ──────────────────────────────────────────

(function buildCalendar() {
  const container = document.getElementById('calendarWidget');
  if (!container) return;

  let current = new Date();
  const DAYS = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];

  function render(date) {
    const today = new Date();
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const prevDays = new Date(year, month, 0).getDate();

    let cells = '';
    for (let i = firstDay - 1; i >= 0; i--) {
      cells += `<div class="cal-day other-month">${prevDays - i}</div>`;
    }
    for (let d = 1; d <= daysInMonth; d++) {
      const isToday = d === today.getDate() && month === today.getMonth() && year === today.getFullYear();
      cells += `<div class="cal-day${isToday ? ' today' : ''}" data-date="${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}">${d}</div>`;
    }
    const remaining = 42 - firstDay - daysInMonth;
    for (let d = 1; d <= remaining && d <= 14; d++) {
      cells += `<div class="cal-day other-month">${d}</div>`;
    }

    container.innerHTML = `
      <div class="cal-header">
        <span class="cal-month">${MONTHS[month]} ${year}</span>
        <div style="display:flex;gap:4px">
          <button class="cal-nav-btn" id="calPrev"><i class="bi bi-chevron-left"></i></button>
          <button class="cal-nav-btn" id="calNext"><i class="bi bi-chevron-right"></i></button>
        </div>
      </div>
      <div class="cal-grid">
        ${DAYS.map(d => `<div class="cal-dow">${d}</div>`).join('')}
        ${cells}
      </div>
    `;

    document.getElementById('calPrev').addEventListener('click', () => {
      current = new Date(year, month - 1, 1);
      render(current);
    });
    document.getElementById('calNext').addEventListener('click', () => {
      current = new Date(year, month + 1, 1);
      render(current);
    });
  }

  render(current);
})();

// ── UPCOMING ASSIGNMENTS WIDGET ──────────────────────────────

async function loadUpcomingWidget() {
  const el = document.getElementById('upcomingWidget');
  if (!el) return;
  try {
    const data = await ajaxGet(`${APP_URL}/api/upcoming.php`);
    if (!data.assignments || data.assignments.length === 0) {
      el.innerHTML = `<div class="empty-state" style="padding:16px"><i class="bi bi-check2-all"></i><p>All caught up!</p></div>`;
      return;
    }

    const now = Date.now();
    el.innerHTML = data.assignments.map(a => {
      const dl = new Date(a.deadline).getTime();
      const diff = dl - now;
      const isSubmitted = a.submission_status === 'Submitted' || a.submission_status === 'Graded';
      const isLate = diff < 0;
      const isSoon = diff < 86400000 && !isLate;

      const cls = isSubmitted ? 'submitted' : (isLate ? 'late' : 'pending');
      const pct = isSubmitted ? '✓' : (isLate ? '!' : '–');
      const circleClass = cls === 'pending' ? 'dark' : '';
      const titleClass  = cls === 'pending' ? 'dark' : '';
      const metaClass   = cls === 'pending' ? 'dark' : '';
      const arrowClass  = cls === 'pending' ? 'dark' : '';

      const dlStr = isLate ? 'Past due' : (isSoon ? 'Due soon' : new Date(a.deadline).toLocaleDateString('en-US', {month:'short', day:'numeric'}));

      return `
        <a href="${APP_URL}/assignments.php?id=${a.assignment_id}" class="progress-item ${cls}" style="text-decoration:none">
          <div class="progress-circle ${circleClass}">${pct}</div>
          <div class="progress-info">
            <div class="progress-title ${titleClass}">${a.title}</div>
            <div class="progress-meta ${metaClass}">${a.subject_code} · ${dlStr}</div>
          </div>
          <i class="bi bi-chevron-right progress-arrow ${arrowClass}"></i>
        </a>`;
    }).join('');
  } catch {
    el.innerHTML = `<div class="empty-state" style="padding:12px"><p>Failed to load</p></div>`;
  }
}

loadUpcomingWidget();

// ── GLOBAL SEARCH ────────────────────────────────────────────

const searchInput   = document.getElementById('globalSearch');
const searchResults = document.getElementById('searchResults');

const doSearch = debounce(async (q) => {
  if (q.length < 2) { searchResults.style.display = 'none'; return; }
  try {
    const data = await ajaxGet(`${APP_URL}/api/search.php`, { q });
    if (!data.results || data.results.length === 0) {
      searchResults.innerHTML = `<div class="search-result-item"><span style="color:var(--clr-text-muted);font-size:13px">No results for "${q}"</span></div>`;
      searchResults.style.display = 'block';
      return;
    }
    const typeIcon = { assignment: 'bi-clipboard2-check', announcement: 'bi-megaphone', subject: 'bi-journal-bookmark', group: 'bi-people' };
    const typeColor = { assignment: '#8A70D6', announcement: '#E8A838', subject: '#5BAEE8', group: '#5CB85C' };
    searchResults.innerHTML = data.results.map(r => `
      <a href="${r.url}" class="search-result-item">
        <div class="sr-icon" style="background:${typeColor[r.type]}20;color:${typeColor[r.type]}"><i class="bi ${typeIcon[r.type]}"></i></div>
        <div>
          <div class="sr-label">${r.title}</div>
          <div class="sr-meta">${r.subtitle || r.type}</div>
        </div>
      </a>
    `).join('');
    searchResults.style.display = 'block';
  } catch {}
}, 350);

if (searchInput) {
  searchInput.addEventListener('input', e => doSearch(e.target.value.trim()));
  searchInput.addEventListener('focus', () => { if (searchInput.value.trim().length > 1) searchResults.style.display = 'block'; });
  document.addEventListener('click', (e) => {
    if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
      searchResults.style.display = 'none';
    }
  });
}

// ── MODAL HELPER ─────────────────────────────────────────────

const globalModal = new bootstrap.Modal(document.getElementById('globalModal'));

function showModal(title, bodyHTML, footerHTML = '') {
  document.getElementById('globalModalTitle').textContent = title;
  document.getElementById('globalModalBody').innerHTML = bodyHTML;
  document.getElementById('globalModalFooter').innerHTML = footerHTML;
  globalModal.show();
}

function hideModal() { globalModal.hide(); }

// ── CONFIRM DELETE ───────────────────────────────────────────

function confirmDelete(message, onConfirm) {
  showModal(
    'Confirm Delete',
    `<div style="text-align:center;padding:12px 0">
       <i class="bi bi-exclamation-triangle-fill" style="font-size:42px;color:var(--clr-danger);display:block;margin-bottom:12px"></i>
       <p style="font-size:15px">${message}</p>
     </div>`,
    `<button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
     <button class="btn-danger-ch" id="confirmDeleteBtn">Delete</button>`
  );
  document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
    hideModal();
    await onConfirm();
  });
}

// ── FILE UPLOAD DRAG & DROP ──────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
  $$('.file-drop-zone').forEach(zone => {
    const input = zone.querySelector('input[type=file]');
    zone.addEventListener('click', () => input?.click());
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('drag-over');
      if (input && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        const fname = zone.querySelector('.file-name');
        if (fname) fname.textContent = e.dataTransfer.files[0].name;
      }
    });
    input?.addEventListener('change', () => {
      const fname = zone.querySelector('.file-name');
      if (fname && input.files.length) fname.textContent = input.files[0].name;
    });
  });
});

// Expose helpers globally
window.toast = toast;
window.ajaxPost = ajaxPost;
window.ajaxGet = ajaxGet;
window.showModal = showModal;
window.hideModal = hideModal;
window.confirmDelete = confirmDelete;
