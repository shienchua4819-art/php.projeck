/**
 * Admin > Riders page: searchable/filterable table, auto-refreshing
 * so admin can see status/location changes in near real time.
 */

let riderStatusFilter = '';

async function loadRiders() {
    const search = document.getElementById('riderSearch').value.trim();
    const params = new URLSearchParams({ search, status: riderStatusFilter });

    const result = await apiGet(APP_BASE_URL + '/api/get_riders.php?' + params.toString());
    if (!result.success) {
        showToast(result.message || 'Failed to load riders.', 'error');
        return;
    }
    renderRidersTable(result.riders);
}

function renderRidersTable(riders) {
    const body = document.getElementById('ridersTableBody');

    if (riders.length === 0) {
        body.innerHTML = '<tr><td colspan="7" class="table-empty">No riders found.</td></tr>';
        return;
    }

    body.innerHTML = riders.map((r) => `
        <tr>
            <td>
                <div style="display:flex; align-items:center; gap:10px;">
                    <div class="rider-avatar">${initials(r.full_name)}</div>
                    <div>
                        <div style="font-weight:600;">${escapeHtml(r.full_name)}</div>
                        <div class="text-muted" style="font-size:12px;">@${escapeHtml(r.username)}</div>
                    </div>
                </div>
            </td>
            <td>${escapeHtml(r.phone || '-')}<br><span class="text-muted" style="font-size:12px;">${escapeHtml(r.email)}</span></td>
            <td>${escapeHtml(r.vehicle_type || '-')}<br><span class="text-muted" style="font-size:12px;">${escapeHtml(r.vehicle_plate_number || '')}</span></td>
            <td>${riderStatusBadgeHtml(r.availability_status)}</td>
            <td>${r.active_parcels}</td>
            <td>${r.total_deliveries}</td>
            <td class="text-muted">${r.last_update_human}</td>
        </tr>
    `).join('');
}

document.getElementById('riderSearch').addEventListener('input', debounce(loadRiders, 350));

document.querySelectorAll('#riderStatusFilters .filter-pill').forEach((pill) => {
    pill.addEventListener('click', () => {
        document.querySelectorAll('#riderStatusFilters .filter-pill').forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');
        riderStatusFilter = pill.dataset.status;
        loadRiders();
    });
});

document.addEventListener('DOMContentLoaded', () => {
    loadRiders();
    setInterval(loadRiders, 10000);
});
