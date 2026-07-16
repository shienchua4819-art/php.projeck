/**
 * Rider dashboard logic: online/offline toggle (which starts/stops
 * GPS tracking), assigned parcel list, and the status-update flow
 * including camera capture / gallery upload for proof of delivery.
 */

let capturedPhotoBlob = null;

/* ---------------- online / offline + GPS wiring ---------------- */
const statusSwitch = document.getElementById('statusSwitch');

if (statusSwitch) {
    // Reflect whatever status the server rendered on page load.
    const initialOnline = document.getElementById('statusLabel').classList.contains('online');
    statusSwitch.checked = initialOnline;
    if (initialOnline) beginTracking();

    statusSwitch.addEventListener('change', async () => {
        const goingOnline = statusSwitch.checked;

        const result = await apiPostJson(APP_BASE_URL + '/api/toggle_status.php', {
            status: goingOnline ? 'online' : 'offline',
        });

        if (!result.success) {
            showToast(result.message || 'Could not update status.', 'error');
            statusSwitch.checked = !goingOnline; // revert the toggle
            return;
        }

        updateStatusLabel(goingOnline);

        if (goingOnline) {
            beginTracking();
        } else {
            RiderTracking.stop();
            setGpsIndicator(false, 'Tracking stopped');
        }
    });
}

function updateStatusLabel(online) {
    const label = document.getElementById('statusLabel');
    label.textContent = online ? 'Online' : 'Offline';
    label.className = 'status-label ' + (online ? 'online' : 'offline');
}

function beginTracking() {
    const started = RiderTracking.start(LOCATION_UPDATE_INTERVAL || 15, (position) => {
        const coords = position.coords;
        setGpsIndicator(true, `Lat ${coords.latitude.toFixed(5)}, Lng ${coords.longitude.toFixed(5)}`);
    });
    if (!started) statusSwitch.checked = false;
}

function setGpsIndicator(active, text) {
    const pulse = document.getElementById('gpsPulse');
    const label = document.getElementById('gpsStatusText');
    if (!pulse || !label) return;
    pulse.classList.toggle('inactive', !active);
    label.textContent = text;
}

// Stop the watchPosition loop cleanly if the rider closes the tab while online.
window.addEventListener('beforeunload', () => RiderTracking.stop());

/* ---------------- parcel list ---------------- */
async function loadMyParcels() {
    const container = document.getElementById('parcelsList');
    if (!container) return;

    const result = await apiGet(APP_BASE_URL + '/api/get_my_parcels.php?filter=active');
    if (!result.success) {
        container.innerHTML = `<div class="empty-state">${escapeHtml(result.message || 'Failed to load parcels.')}</div>`;
        return;
    }

    renderParcelCards(result.parcels, container);

    document.getElementById('pendingCount').textContent = result.parcels.filter((p) => p.status === 'pending').length;
    document.getElementById('transitCount').textContent = result.parcels.filter((p) => p.status === 'out_for_delivery').length;
}

function renderParcelCards(parcels, container) {
    if (parcels.length === 0) {
        container.innerHTML = '<div class="empty-state"><h3>No parcels assigned</h3><p>New assignments from the admin will appear here.</p></div>';
        return;
    }

    container.innerHTML = parcels.map((p) => `
        <div class="parcel-card">
            <div class="parcel-card-top">
                <span class="parcel-tracking">${escapeHtml(p.tracking_number)}</span>
                ${statusBadgeHtml(p.status)}
            </div>
            <div class="parcel-addr"><strong>To:</strong> ${escapeHtml(p.receiver_name)}</div>
            <div class="parcel-addr">${escapeHtml(p.receiver_address)}</div>
            <div class="parcel-addr">&#128222; ${escapeHtml(p.receiver_phone)}</div>
            ${p.cod_amount > 0 ? `<div class="parcel-addr"><strong>COD:</strong> RM ${parseFloat(p.cod_amount).toFixed(2)}</div>` : ''}
            <div class="parcel-actions">
                <a class="btn btn-outline btn-sm" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(p.receiver_address)}" target="_blank">&#128506; Navigate</a>
                <button class="btn btn-primary btn-sm" onclick="openStatusModal(${p.id}, '${p.status}')">Update Status</button>
            </div>
        </div>
    `).join('');
}

/* ---------------- status update modal ---------------- */
function openStatusModal(parcelId, currentStatus) {
    document.getElementById('statusParcelId').value = parcelId;
    document.getElementById('statusModalTitle').textContent = 'Update Parcel Status';

    const select = document.getElementById('statusSelect');
    select.value = currentStatus === 'pending' ? 'out_for_delivery' : currentStatus;
    toggleProofFields();
    resetCameraUI();

    openModal('statusModal');
}

function closeStatusModal() {
    closeModal('statusModal');
    CameraCapture.close();
    resetCameraUI();
}

function toggleProofFields() {
    const status = document.getElementById('statusSelect').value;
    document.getElementById('proofFields').style.display = (status === 'delivered' || status === 'failed') ? 'block' : 'none';
}

function resetCameraUI() {
    capturedPhotoBlob = null;
    document.getElementById('cameraFrame').style.display = 'none';
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('openCameraBtn').style.display = 'inline-flex';
    document.getElementById('captureBtn').style.display = 'none';
    document.getElementById('retakeBtn').style.display = 'none';
    document.getElementById('galleryInput').value = '';
}

async function startCamera() {
    document.getElementById('cameraFrame').style.display = 'block';
    const opened = await CameraCapture.open(document.getElementById('cameraVideo'));
    if (!opened) return;
    document.getElementById('openCameraBtn').style.display = 'none';
    document.getElementById('captureBtn').style.display = 'inline-flex';
}

async function capturePhoto() {
    const video = document.getElementById('cameraVideo');
    const blob = await CameraCapture.captureCompressed(video);
    capturedPhotoBlob = blob;

    const preview = document.getElementById('capturedPreview');
    preview.src = URL.createObjectURL(blob);
    preview.style.display = 'block';

    document.getElementById('cameraFrame').style.display = 'none';
    document.getElementById('captureBtn').style.display = 'none';
    document.getElementById('retakeBtn').style.display = 'inline-flex';
    CameraCapture.close();
}

function retakePhoto() {
    capturedPhotoBlob = null;
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('retakeBtn').style.display = 'none';
    startCamera();
}

async function handleGalleryUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    const blob = await CameraCapture.compressFile(file);
    capturedPhotoBlob = blob;

    const preview = document.getElementById('capturedPreview');
    preview.src = URL.createObjectURL(blob);
    preview.style.display = 'block';
    document.getElementById('openCameraBtn').style.display = 'none';
}

/* ---------------- submit status update ---------------- */
const statusForm = document.getElementById('statusForm');
if (statusForm) {
    statusForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const status = document.getElementById('statusSelect').value;
        const parcelId = document.getElementById('statusParcelId').value;
        const remarks = document.getElementById('remarksInput')?.value.trim() || '';

        if ((status === 'delivered' || status === 'failed')) {
            if (!capturedPhotoBlob) {
                showToast('Please capture or upload a proof photo.', 'error');
                return;
            }
            if (remarks === '') {
                showToast('Please add a delivery remark.', 'error');
                return;
            }
        }

        const formData = new FormData();
        formData.append('parcel_id', parcelId);
        formData.append('status', status);
        formData.append('remarks', remarks);
        formData.append('csrf_token', CSRF_TOKEN);
        if (capturedPhotoBlob) {
            formData.append('proof_photo', capturedPhotoBlob, 'proof.jpg');
        }

        const btn = document.getElementById('statusSubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Updating...';

        const result = await apiPostForm(APP_BASE_URL + '/api/update_parcel_status.php', formData);

        btn.disabled = false;
        btn.textContent = 'Update Status';

        if (result.success) {
            showToast(result.message, 'success');
            closeStatusModal();
            loadMyParcels();
        } else {
            showToast(result.message || 'Failed to update status.', 'error');
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    loadMyParcels();
    setInterval(loadMyParcels, 20000);
});
