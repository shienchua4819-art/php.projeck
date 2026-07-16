/**
 * Rider > History page: list of completed (delivered/failed) parcels.
 */

async function loadHistory() {
    const container = document.getElementById('historyList');
    const result = await apiGet(APP_BASE_URL + '/api/get_my_parcels.php?filter=history');

    if (!result.success) {
        container.innerHTML = `<div class="empty-state">${escapeHtml(result.message || 'Failed to load history.')}</div>`;
        return;
    }

    if (result.parcels.length === 0) {
        container.innerHTML = '<div class="empty-state"><h3>No completed deliveries yet</h3><p>Finished parcels will show up here.</p></div>';
        return;
    }

    container.innerHTML = result.parcels.map((p) => `
        <div class="parcel-card">
            <div class="parcel-card-top">
                <span class="parcel-tracking">${escapeHtml(p.tracking_number)}</span>
                ${statusBadgeHtml(p.status)}
            </div>
            <div class="parcel-addr"><strong>To:</strong> ${escapeHtml(p.receiver_name)}</div>
            <div class="parcel-addr">${escapeHtml(p.receiver_address)}</div>
            <div class="parcel-addr text-muted">Completed ${new Date(p.updated_at.replace(' ', 'T')).toLocaleString('en-MY')}</div>
        </div>
    `).join('');
}

document.addEventListener('DOMContentLoaded', loadHistory);
