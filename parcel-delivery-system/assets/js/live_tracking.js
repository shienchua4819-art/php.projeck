/**
 * Admin > Live Tracking page: full-size map of all riders with
 * current GPS positions (polled every few seconds) plus a route
 * history / replay tool for reviewing a rider's past deliveries.
 */

let liveMap = null;
let liveMarkers = {};
let routeLayer = null;

function initLiveMap() {
    liveMap = L.map('liveMap').setView([3.1390, 101.6869], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(liveMap);
}

function riderDivIcon(online) {
    const color = online ? '#1FA97E' : '#B7BAC8';
    return L.divIcon({
        className: 'rider-marker',
        html: `<div style="width:18px;height:18px;border-radius:50%;background:${color};border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`,
        iconSize: [18, 18],
        iconAnchor: [9, 9],
    });
}

async function refreshLiveMap() {
    const result = await apiGet(APP_BASE_URL + '/api/get_rider_locations.php');
    if (!result.success) return;

    const seenIds = new Set();

    result.riders.forEach((rider) => {
        seenIds.add(rider.id);
        const latLng = [parseFloat(rider.current_latitude), parseFloat(rider.current_longitude)];
        const isOnline = rider.availability_status === 'online';
        const popupHtml = `<strong>${escapeHtml(rider.full_name)}</strong><br>${rider.vehicle_type || ''} ${rider.vehicle_plate_number || ''}<br>Updated ${rider.last_update_human}`;

        if (liveMarkers[rider.id]) {
            liveMarkers[rider.id].setLatLng(latLng).setIcon(riderDivIcon(isOnline)).setPopupContent(popupHtml);
        } else {
            liveMarkers[rider.id] = L.marker(latLng, { icon: riderDivIcon(isOnline) })
                .addTo(liveMap)
                .bindPopup(popupHtml);
        }
    });

    Object.keys(liveMarkers).forEach((id) => {
        if (!seenIds.has(Number(id))) {
            liveMap.removeLayer(liveMarkers[id]);
            delete liveMarkers[id];
        }
    });

    renderLiveRidersList(result.riders);
    populateRouteRiderSelect(result.riders);
}

function renderLiveRidersList(riders) {
    const container = document.getElementById('liveRidersList');

    if (riders.length === 0) {
        container.innerHTML = '<div class="empty-state">No GPS data yet.</div>';
        return;
    }

    container.innerHTML = riders.map((r) => `
        <div class="rider-mini-row" style="cursor:pointer;" onclick="focusRider(${r.id}, ${r.current_latitude}, ${r.current_longitude})">
            <div class="rider-avatar">${initials(r.full_name)}</div>
            <div class="rider-mini-info">
                <div class="name">
                    <span class="status-dot ${r.availability_status}"></span>${escapeHtml(r.full_name)}
                </div>
                <div class="meta">${r.active_parcels} active parcel(s) &middot; ${r.last_update_human}</div>
            </div>
        </div>
    `).join('');
}

function focusRider(riderId, lat, lng) {
    liveMap.setView([lat, lng], 16);
    liveMarkers[riderId]?.openPopup();
}

/* prevent re-populating the <select> (and losing the user's current pick) on every poll */
let routeSelectPopulated = new Set();
function populateRouteRiderSelect(riders) {
    const select = document.getElementById('routeRiderSelect');
    riders.forEach((r) => {
        if (routeSelectPopulated.has(r.id)) return;
        routeSelectPopulated.add(r.id);
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.full_name;
        select.appendChild(opt);
    });
}

async function loadRouteHistory() {
    const riderId = document.getElementById('routeRiderSelect').value;
    const date = document.getElementById('routeDate').value;

    if (!riderId || !date) {
        showToast('Please select a rider and a date.', 'error');
        return;
    }

    const result = await apiGet(`/parcel-delivery-system/api/get_rider_route.php?rider_id=${riderId}&date=${date}`);
    if (!result.success) {
        showToast(result.message || 'Failed to load route.', 'error');
        return;
    }

    if (routeLayer) {
        liveMap.removeLayer(routeLayer);
        routeLayer = null;
    }

    if (result.points.length === 0) {
        showToast('No GPS history found for that date.', 'info');
        return;
    }

    const latLngs = result.points.map((p) => [parseFloat(p.latitude), parseFloat(p.longitude)]);
    routeLayer = L.polyline(latLngs, { color: '#FF6A3D', weight: 4, opacity: 0.85 }).addTo(liveMap);

    L.marker(latLngs[0], { icon: riderDivIcon(true) }).addTo(routeLayer);
    liveMap.fitBounds(routeLayer.getBounds(), { padding: [30, 30] });

    showToast(`Loaded ${result.points.length} GPS points for that day.`, 'success');
}

document.addEventListener('DOMContentLoaded', () => {
    initLiveMap();
    document.getElementById('routeDate').value = new Date().toISOString().slice(0, 10);
    refreshLiveMap();
    setInterval(refreshLiveMap, 8000);
});
