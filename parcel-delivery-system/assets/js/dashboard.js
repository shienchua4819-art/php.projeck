/**
 * Admin dashboard: pulls summary stats + a small live map, refreshed
 * every few seconds via AJAX so the numbers stay current without a
 * page reload.
 */

let dashboardMap = null;
let dashboardMarkers = {};

function initDashboardMap() {
    dashboardMap = L.map('dashboardMap').setView([3.1390, 101.6869], 12); // default: Kuala Lumpur
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(dashboardMap);
}

function riderDivIcon(online) {
    const color = online ? '#1FA97E' : '#B7BAC8';
    return L.divIcon({
        className: 'rider-marker',
        html: `<div style="width:16px;height:16px;border-radius:50%;background:${color};border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`,
        iconSize: [16, 16],
        iconAnchor: [8, 8],
    });
}

function updateDashboardMapMarkers(riders) {
    const seenIds = new Set();

    riders.forEach((rider) => {
        if (!rider.current_latitude || !rider.current_longitude) return;
        seenIds.add(rider.id);
        const latLng = [parseFloat(rider.current_latitude), parseFloat(rider.current_longitude)];

        if (dashboardMarkers[rider.id]) {
            dashboardMarkers[rider.id].setLatLng(latLng);
        } else {
            dashboardMarkers[rider.id] = L.marker(latLng, { icon: riderDivIcon(true) })
                .addTo(dashboardMap)
                .bindPopup(rider.full_name);
        }
    });

    Object.keys(dashboardMarkers).forEach((id) => {
        if (!seenIds.has(Number(id))) {
            dashboardMap.removeLayer(dashboardMarkers[id]);
            delete dashboardMarkers[id];
        }
    });
}

async function refreshDashboardStats() {
    const result = await apiGet(APP_BASE_URL + '/api/get_dashboard_stats.php');
    if (!result.success) return;

    document.getElementById('statTotalRiders').textContent = result.stats.total_riders;
    document.getElementById('statOnlineRiders').textContent = result.stats.online_riders;
    document.getElementById('statOfflineRiders').textContent = result.stats.offline_riders;
    document.getElementById('statTotalParcels').textContent = result.stats.total_parcels;
    document.getElementById('statPendingParcels').textContent = result.stats.pending_parcels;
    document.getElementById('statDeliveredParcels').textContent = result.stats.delivered_parcels;

    renderOnlineRidersList(result.online_riders);
    renderRecentParcels(result.recent_parcels);

    if (dashboardMap) updateDashboardMapMarkers(result.online_riders);
}

function renderOnlineRidersList(riders) {
    const container = document.getElementById('onlineRidersList');

    if (riders.length === 0) {
        container.innerHTML = '<div class="empty-state">No riders online right now.</div>';
        return;
    }

    container.innerHTML = riders.map((r) => `
        <div class="rider-mini-row">
            <div class="rider-avatar">${initials(r.full_name)}</div>
            <div class="rider-mini-info">
                <div class="name"><span class="status-dot online"></span>${escapeHtml(r.full_name)}</div>
                <div class="meta">Updated ${r.last_update_human}</div>
            </div>
        </div>
    `).join('');
}

function renderRecentParcels(parcels) {
    const body = document.getElementById('recentParcelsBody');

    if (parcels.length === 0) {
        body.innerHTML = '<tr><td colspan="4" class="table-empty">No parcel activity yet.</td></tr>';
        return;
    }

    body.innerHTML = parcels.map((p) => `
        <tr>
            <td><strong>${escapeHtml(p.tracking_number)}</strong></td>
            <td>${p.rider_name ? escapeHtml(p.rider_name) : '<span class="text-muted">Unassigned</span>'}</td>
            <td>${statusBadgeHtml(p.status)}</td>
            <td class="text-muted">${escapeHtml(p.updated_at)}</td>
        </tr>
    `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    initDashboardMap();
    refreshDashboardStats();
    setInterval(refreshDashboardStats, 8000);
});
