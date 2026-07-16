/**
 * Admin > Parcels page logic: search/filter table, create/edit modal,
 * detail/proof-photo modal, delete confirmation.
 */

let currentStatusFilter = '';
let ridersCache = [];

async function loadParcels() {
    const search = document.getElementById('parcelSearch').value.trim();
    const params = new URLSearchParams({ search, status: currentStatusFilter });

    const result = await apiGet(APP_BASE_URL + '/api/get_parcels.php?' + params.toString());
    if (!result.success) {
        showToast(result.message || 'Failed to load parcels.', 'error');
        return;
    }
    renderParcelsTable(result.parcels);
}

function renderParcelsTable(parcels) {
    const body = document.getElementById('parcelsTableBody');

    if (parcels.length === 0) {
        body.innerHTML = '<tr><td colspan="7" class="table-empty">No parcels found.</td></tr>';
        return;
    }

    body.innerHTML = parcels.map((p) => `
        <tr>
            <td><strong>${escapeHtml(p.tracking_number)}</strong></td>
            <td>${escapeHtml(p.receiver_name)}<br><span class="text-muted" style="font-size:12px;">${escapeHtml(p.receiver_phone)}</span></td>
            <td>${p.rider_name ? escapeHtml(p.rider_name) : '<span class="text-muted">Unassigned</span>'}</td>
            <td>RM ${parseFloat(p.cod_amount).toFixed(2)}</td>
            <td>${statusBadgeHtml(p.status)}</td>
            <td class="text-muted">${formatDate(p.created_at)}</td>
            <td class="row-actions">
                <button class="btn btn-outline btn-sm" onclick="viewParcelDetail(${p.id})">View</button>
                <button class="btn btn-outline btn-sm" onclick="openEditParcelModal(${p.id})">Edit</button>
                <button class="btn btn-danger btn-sm" onclick="deleteParcel(${p.id}, '${escapeHtml(p.tracking_number)}')">Delete</button>
            </td>
        </tr>
    `).join('');
}

function formatDate(str) {
    const d = new Date(str.replace(' ', 'T'));
    return d.toLocaleDateString('en-MY', { day: '2-digit', month: 'short', year: 'numeric' });
}

/* ---------------- riders dropdown ---------------- */
async function loadRidersDropdown() {
    const result = await apiGet(APP_BASE_URL + '/api/get_riders.php');
    if (!result.success) return;
    ridersCache = result.riders;

    const select = document.getElementById('riderSelect');
    select.innerHTML = '<option value="">-- Unassigned --</option>' +
        ridersCache.map((r) => `<option value="${r.id}">${escapeHtml(r.full_name)} (${r.availability_status})</option>`).join('');
}

/* ---------------- create / edit modal ---------------- */
function openCreateParcelModal() {
    document.getElementById('parcelForm').reset();
    document.getElementById('parcelId').value = '';
    document.getElementById('parcelModalTitle').textContent = 'New Parcel';
    document.getElementById('codAmount').value = '0';
    openModal('parcelModal');
}

async function openEditParcelModal(parcelId) {
    const result = await apiGet(APP_BASE_URL + '/api/get_parcel_detail.php?parcel_id=' + parcelId);
    if (!result.success) {
        showToast(result.message, 'error');
        return;
    }
    const p = result.parcel;

    document.getElementById('parcelModalTitle').textContent = 'Edit Parcel ' + p.tracking_number;
    document.getElementById('parcelId').value = p.id;
    document.getElementById('senderName').value = p.sender_name;
    document.getElementById('senderPhone').value = p.sender_phone;
    document.getElementById('senderAddress').value = p.sender_address;
    document.getElementById('receiverName').value = p.receiver_name;
    document.getElementById('receiverPhone').value = p.receiver_phone;
    document.getElementById('receiverAddress').value = p.receiver_address;
    document.getElementById('parcelDescription').value = p.parcel_description || '';
    document.getElementById('weightKg').value = p.weight_kg || '';
    document.getElementById('codAmount').value = p.cod_amount;
    document.getElementById('riderSelect').value = p.rider_id || '';

    openModal('parcelModal');
}

document.getElementById('parcelForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const parcelId = document.getElementById('parcelId').value;
    const endpoint = parcelId
        ? APP_BASE_URL + '/api/edit_parcel.php'
        : APP_BASE_URL + '/api/create_parcel.php';

    const formData = new FormData(e.target);
    formData.append('csrf_token', CSRF_TOKEN);

    const btn = document.getElementById('parcelSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Saving...';

    const result = await apiPostForm(endpoint, formData);

    btn.disabled = false;
    btn.textContent = 'Save Parcel';

    if (result.success) {
        showToast(result.message, 'success');
        closeModal('parcelModal');
        loadParcels();
    } else {
        showToast(result.message || 'Failed to save parcel.', 'error');
    }
});

/* ---------------- delete ---------------- */
async function deleteParcel(parcelId, trackingNumber) {
    if (!confirm(`Delete parcel ${trackingNumber}? This cannot be undone.`)) return;

    const result = await apiRequest(APP_BASE_URL + '/api/delete_parcel.php', {
        method: 'POST',
        body: JSON.stringify({ parcel_id: parcelId, csrf_token: CSRF_TOKEN }),
    });

    if (result.success) {
        showToast('Parcel deleted.', 'success');
        loadParcels();
    } else {
        showToast(result.message || 'Failed to delete parcel.', 'error');
    }
}

/* ---------------- detail / proof modal ---------------- */
async function viewParcelDetail(parcelId) {
    openModal('parcelDetailModal');
    document.getElementById('parcelDetailBody').innerHTML = 'Loading...';

    const result = await apiGet(APP_BASE_URL + '/api/get_parcel_detail.php?parcel_id=' + parcelId);
    if (!result.success) {
        document.getElementById('parcelDetailBody').innerHTML = `<p>${escapeHtml(result.message)}</p>`;
        return;
    }

    const p = result.parcel;

    const historyHtml = result.history.map((h) => `
        <div class="rider-mini-row">
            <div class="rider-mini-info">
                <div class="name">${statusBadgeHtml(h.status)} <span class="text-muted" style="font-size:12px;">by ${escapeHtml(h.updated_by_name || 'system')}</span></div>
                <div class="meta">${h.remarks ? escapeHtml(h.remarks) + ' &middot; ' : ''}${formatDate(h.created_at)}</div>
            </div>
        </div>
    `).join('') || '<p class="text-muted">No status history yet.</p>';

    const photosHtml = result.photos.map((photo) => `
        <img src="${photo.photo_url}" class="proof-thumb" onclick="window.open('${photo.photo_url}', '_blank')" title="${escapeHtml(photo.remarks || '')}">
    `).join('') || '<p class="text-muted">No proof photos uploaded.</p>';

    document.getElementById('parcelDetailBody').innerHTML = `
        <div class="form-row">
            <div style="flex:1;">
                <h4>${escapeHtml(p.tracking_number)} ${statusBadgeHtml(p.status)}</h4>
                <p class="text-muted" style="margin-bottom:4px;"><strong>From:</strong> ${escapeHtml(p.sender_name)}, ${escapeHtml(p.sender_address)}</p>
                <p class="text-muted"><strong>To:</strong> ${escapeHtml(p.receiver_name)}, ${escapeHtml(p.receiver_address)}</p>
                <p class="text-muted">Rider: ${p.rider_name ? escapeHtml(p.rider_name) : 'Unassigned'}</p>
            </div>
        </div>
        <h4 style="margin-top:20px;">Proof of Delivery</h4>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">${photosHtml}</div>
        <h4 style="margin-top:20px;">Status History</h4>
        ${historyHtml}
    `;
}

/* ---------------- search + filter wiring ---------------- */
document.getElementById('parcelSearch').addEventListener('input', debounce(loadParcels, 350));

document.querySelectorAll('#parcelStatusFilters .filter-pill').forEach((pill) => {
    pill.addEventListener('click', () => {
        document.querySelectorAll('#parcelStatusFilters .filter-pill').forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');
        currentStatusFilter = pill.dataset.status;
        loadParcels();
    });
});

document.addEventListener('DOMContentLoaded', () => {
    loadParcels();
    loadRidersDropdown();
    setInterval(loadParcels, 15000);
});
