/**
 * Small fetch() wrapper shared by admin.js and rider.js.
 * Automatically attaches the CSRF token and parses JSON responses.
 */

const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

async function apiRequest(url, options = {}) {
    const headers = Object.assign(
        { 'X-CSRF-Token': CSRF_TOKEN },
        options.headers || {}
    );

    // Let the browser set the multipart boundary itself when sending FormData.
    if (!(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(url, Object.assign({}, options, { headers }));
    let data;

    try {
        data = await response.json();
    } catch (err) {
        data = { success: false, message: 'Unexpected server response.' };
    }

    if (!response.ok && !data.message) {
        data.message = 'Request failed (' + response.status + ').';
    }

    return data;
}

function apiGet(url) {
    return apiRequest(url, { method: 'GET' });
}

function apiPostJson(url, payload) {
    return apiRequest(url, { method: 'POST', body: JSON.stringify(payload) });
}

function apiPostForm(url, formData) {
    return apiRequest(url, { method: 'POST', body: formData });
}

/** Toast notifications, shared across admin and rider pages. */
function showToast(message, type = 'info') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

function debounce(fn, delay = 350) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

/** Escapes text before injecting into innerHTML templates. */
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

/** Two-letter initials used for avatar placeholders. */
function initials(name) {
    return (name || '?').split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();
}

/** Renders a colored status badge for a parcel status value. */
function statusBadgeHtml(status) {
    const map = {
        pending: ['Pending', 'badge-pending'],
        out_for_delivery: ['Out for Delivery', 'badge-transit'],
        delivered: ['Delivered', 'badge-delivered'],
        failed: ['Failed Delivery', 'badge-failed'],
    };
    const [label, cls] = map[status] || [status, 'badge-pending'];
    return `<span class="badge ${cls}">${label}</span>`;
}

/** Renders an online/offline badge for a rider status value. */
function riderStatusBadgeHtml(status) {
    return status === 'online'
        ? '<span class="badge badge-online"><span class="status-dot online"></span>Online</span>'
        : '<span class="badge badge-offline"><span class="status-dot offline"></span>Offline</span>';
}
