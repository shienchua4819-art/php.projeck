/**
 * Admin > Activity Logs page: searchable audit trail table.
 */

async function loadLogs() {
    const search = document.getElementById('logSearch').value.trim();
    const result = await apiGet(APP_BASE_URL + '/api/get_activity_logs.php?search=' + encodeURIComponent(search));

    if (!result.success) {
        showToast(result.message || 'Failed to load logs.', 'error');
        return;
    }
    renderLogsTable(result.logs);
}

const actionLabels = {
    login: 'Logged In',
    login_failed: 'Login Failed',
    logout: 'Logged Out',
    status_toggle: 'Status Changed',
    parcel_created: 'Parcel Created',
    parcel_updated: 'Parcel Updated',
    parcel_deleted: 'Parcel Deleted',
    parcel_assigned: 'Parcel Assigned',
    parcel_status_update: 'Parcel Status Update',
    profile_updated: 'Profile Updated',
};

function renderLogsTable(logs) {
    const body = document.getElementById('logsTableBody');

    if (logs.length === 0) {
        body.innerHTML = '<tr><td colspan="6" class="table-empty">No activity found.</td></tr>';
        return;
    }

    body.innerHTML = logs.map((log) => `
        <tr>
            <td>${log.full_name ? escapeHtml(log.full_name) : '<span class="text-muted">Unknown</span>'}</td>
            <td>${log.role ? `<span class="badge badge-offline">${escapeHtml(log.role)}</span>` : '-'}</td>
            <td><strong>${actionLabels[log.action] || escapeHtml(log.action)}</strong></td>
            <td class="text-muted">${escapeHtml(log.description || '-')}</td>
            <td class="text-muted">${escapeHtml(log.ip_address || '-')}</td>
            <td class="text-muted">${log.time_human}</td>
        </tr>
    `).join('');
}

document.getElementById('logSearch').addEventListener('input', debounce(loadLogs, 350));

document.addEventListener('DOMContentLoaded', () => {
    loadLogs();
    setInterval(loadLogs, 15000);
});
