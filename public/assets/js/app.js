// ============================================================
// ClassHub v2 — app.js
// ============================================================

/* ── AJAX UTILITIES ── */
function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
  }[ch]));
}

async function ajaxPost(url, data = {}) {
  data.csrf_token = window.CSRF_TOKEN || document.querySelector('meta[name=csrf]')?.content || '';
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': window.CSRF_TOKEN || '' },
    body: JSON.stringify(data),
  });
  return res.json();
}

async function ajaxGet(url, params = {}) {
  const qs = new URLSearchParams(params).toString();
  const res = await fetch(qs ? `${url}?${qs}` : url, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  });
  return res.json();
}

/* ── TOAST ── */
function toast(msg, type = 'info', duration = 3500) {
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill' };
  el.innerHTML = `<i class="bi ${icons[type] || icons.info}"></i> ${msg}`;
  document.getElementById('toastContainer')?.appendChild(el);
  setTimeout(() => el.remove(), duration);
}

/* ── MODAL ── */
function showModal(title, body, footer = '') {
  const overlay = document.getElementById('globalModal');
  if (!overlay) return;
  overlay.querySelector('.modal-title').textContent = title;
  overlay.querySelector('#modalBody').innerHTML = body;
  overlay.querySelector('#modalFooter').innerHTML = footer;
  overlay.classList.add('open');
}

function hideModal() {
  document.getElementById('globalModal')?.classList.remove('open');
}

document.getElementById('globalModal')?.addEventListener('click', e => {
  if (e.target === e.currentTarget) hideModal();
});

/* ── CONFIRM DELETE ── */
function confirmDelete(msg, cb) {
  showModal('Confirm Delete',
    `<p style="font-size:14px;color:var(--clr-body)">${msg}</p>`,
    `<button class="btn btn-ghost" onclick="hideModal()">Cancel</button>
     <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>`
  );
  document.getElementById('confirmDeleteBtn').onclick = () => { hideModal(); cb(); };
}

/* ── NOTIFICATIONS ── */
async function loadNotifications() {
  try {
    const data = await ajaxGet(`${APP_URL}/api/notifications.php`);
    const list = document.getElementById('notifList');
    const badge = document.getElementById('notifBadge');
    if (!list) return;
    if (badge) badge.textContent = data.unread > 0 ? data.unread : '';

    if (!data.notifications?.length) {
      list.innerHTML = '<div class="notif-empty"><i class="bi bi-bell-slash" style="font-size:24px;display:block;margin-bottom:8px;opacity:.4"></i>No notifications yet</div>';
      return;
    }
    list.innerHTML = data.notifications.map(n => `
      <a href="${escapeHtml(n.link || '#')}" class="notif-item ${n.is_read ? '' : 'unread'}">
        <div class="notif-dot" style="opacity:${n.is_read ? 0 : 1}"></div>
        <div>
          <div class="notif-text"><strong>${escapeHtml(n.title)}</strong><br>${escapeHtml(n.message)}</div>
          <div class="notif-time">${escapeHtml(n.created_at)}</div>
        </div>
      </a>`).join('');
  } catch(e) {}
}

// Bell toggle
document.getElementById('notifBtn')?.addEventListener('click', async () => {
  const dropdown = document.getElementById('notifDropdown');
  dropdown?.classList.toggle('open');
  if (dropdown?.classList.contains('open')) {
    await loadNotifications();
    ajaxPost(`${APP_URL}/api/notifications.php`, { action: 'mark_read' });
    const badge = document.getElementById('notifBadge');
    if (badge) badge.textContent = '';
  }
});

document.addEventListener('click', e => {
  if (!e.target.closest('#notifBtn') && !e.target.closest('#notifDropdown')) {
    document.getElementById('notifDropdown')?.classList.remove('open');
  }
});

setInterval(loadNotifications, 60000);

/* ── CALENDAR WIDGET ── */
(function initCalendar() {
  const el = document.getElementById('calendarWidget');
  if (!el) return;
  let now = new Date();

  function render(y, m) {
    const firstDay = new Date(y, m, 1).getDay();
    const daysInMonth = new Date(y, m+1, 0).getDate();
    const today = new Date();
    const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];

    let html = `<div class="cal-header">
      <button class="icon-btn" id="calPrev"><i class="bi bi-chevron-left"></i></button>
      <span class="cal-month">${monthNames[m]} ${y}</span>
      <button class="icon-btn" id="calNext"><i class="bi bi-chevron-right"></i></button>
    </div>
    <div class="cal-grid">
      ${['Su','Mo','Tu','We','Th','Fr','Sa'].map(d=>`<div class="cal-day-label">${d}</div>`).join('')}
      ${Array(firstDay).fill('<div></div>').join('')}
      ${Array.from({length:daysInMonth},(_,i)=>{
        const d = i+1;
        const isToday = y===today.getFullYear()&&m===today.getMonth()&&d===today.getDate();
        return `<div class="cal-day${isToday?' today':''}">${d}</div>`;
      }).join('')}
    </div>`;
    el.innerHTML = html;
    document.getElementById('calPrev')?.addEventListener('click',()=>{
      const d=new Date(y,m-1,1); render(d.getFullYear(),d.getMonth());
    });
    document.getElementById('calNext')?.addEventListener('click',()=>{
      const d=new Date(y,m+1,1); render(d.getFullYear(),d.getMonth());
    });
  }
  render(now.getFullYear(), now.getMonth());
})();

/* ── UPCOMING WIDGET ── */
async function loadUpcoming() {
  const el = document.getElementById('upcomingList');
  if (!el) return;
  try {
    const data = await ajaxGet(`${APP_URL}/api/upcoming.php`);
    if (!data.upcoming?.length) {
      el.innerHTML = '<div style="text-align:center;padding:16px;font-size:12px;color:var(--clr-muted)">No upcoming assignments</div>';
      return;
    }
    const colors = { overdue: 'var(--clr-danger)', soon: 'var(--clr-warning)', ok: 'var(--clr-success)' };
    el.innerHTML = data.upcoming.map(a => {
      const dl = new Date(a.deadline);
      const diff = Math.ceil((dl - Date.now()) / 86400000);
      const color = diff < 0 ? colors.overdue : diff <= 2 ? colors.soon : colors.ok;
      const label = diff < 0 ? 'Overdue' : diff === 0 ? 'Due today' : `${diff}d left`;
      const sem = a.semester_id ? `&sem=${encodeURIComponent(a.semester_id)}` : '';
      const course = a.subject_code ? ` - ${escapeHtml(a.subject_code)}` : '';
      return `<a href="${APP_URL}/classroom.php?id=${a.classroom_id}&tab=assignments${sem}" class="upcoming-item">
        <div class="upcoming-dot" style="background:${color}"></div>
        <div>
          <div class="upcoming-title">${escapeHtml(a.title)}</div>
          <div class="upcoming-meta">${escapeHtml(a.classroom_name)}${course} - <span style="color:${color}">${label}</span></div>
        </div>
      </a>`;
    }).join('');
  } catch(e) {
    if (el) el.innerHTML = '<div style="text-align:center;padding:12px;font-size:12px;color:var(--clr-muted)">Failed to load</div>';
  }
}
loadUpcoming();

/* ── GLOBAL SEARCH ── */
let searchTimeout;
const searchInput = document.getElementById('globalSearch');
const searchResults = document.getElementById('searchResults');

searchInput?.addEventListener('input', function() {
  clearTimeout(searchTimeout);
  const q = this.value.trim();
  if (q.length < 2) { searchResults && (searchResults.style.display='none'); return; }
  searchTimeout = setTimeout(async () => {
    try {
      const data = await ajaxGet(`${APP_URL}/api/search.php`, { q });
      if (!searchResults) return;
      if (!data.results?.length) { searchResults.style.display='none'; return; }
      const icons = { classroom:'bi-grid-3x3-gap-fill', course:'bi-journals', assignment:'bi-journal-text', announcement:'bi-megaphone-fill', group:'bi-people-fill' };
      searchResults.innerHTML = data.results.map(r=>`
        <a href="${APP_URL}/${escapeHtml(String(r.url || '').replace(/^\/+/, ''))}" class="search-result-item">
          <div class="search-result-icon"><i class="bi ${icons[r.type]||'bi-search'}"></i></div>
          <div>
            <div style="font-size:13px;font-weight:600;color:var(--clr-dark)">${escapeHtml(r.title)}</div>
            <div style="font-size:11px;color:var(--clr-muted)">${escapeHtml(r.subtitle)}</div>
          </div>
        </a>`).join('');
      searchResults.style.display='block';
    } catch(e){}
  }, 320);
});

document.addEventListener('click', e => {
  if (!e.target.closest('#globalSearch') && !e.target.closest('#searchResults')) {
    if(searchResults) searchResults.style.display='none';
  }
});

/* ── MOBILE SIDEBAR TOGGLE ── */
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
  document.querySelector('.sidebar')?.classList.toggle('open');
});

/* ── COPY JOIN CODE ── */
function copyCode(code) {
  navigator.clipboard.writeText(code).then(() => toast('Join code copied!', 'success'));
}

/* ── FILE DRAG & DROP ── */
document.querySelectorAll('.drop-zone').forEach(zone => {
  const input = zone.querySelector('input[type=file]');
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    if (input && e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      zone.querySelector('.drop-label') && (zone.querySelector('.drop-label').textContent = e.dataTransfer.files[0].name);
    }
  });
  zone.addEventListener('click', () => input?.click());
  input?.addEventListener('change', () => {
    if (input.files[0]) {
      zone.querySelector('.drop-label') && (zone.querySelector('.drop-label').textContent = input.files[0].name);
    }
  });
});
