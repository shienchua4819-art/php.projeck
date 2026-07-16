<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Parcel Management';
$activeNav = 'parcels';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="table-toolbar">
    <div class="search-box">
        <input type="search" id="parcelSearch" placeholder="Search tracking no., receiver, sender...">
    </div>
    <div class="filter-pills" id="parcelStatusFilters">
        <button class="filter-pill active" data-status="">All</button>
        <button class="filter-pill" data-status="pending">Pending</button>
        <button class="filter-pill" data-status="out_for_delivery">Out for Delivery</button>
        <button class="filter-pill" data-status="delivered">Delivered</button>
        <button class="filter-pill" data-status="failed">Failed</button>
    </div>
    <button class="btn btn-accent" onclick="openCreateParcelModal()">+ New Parcel</button>
</div>

<div class="data-table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Tracking No.</th>
                <th>Receiver</th>
                <th>Rider</th>
                <th>COD</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="parcelsTableBody">
            <tr><td colspan="7" class="table-empty">Loading parcels...</td></tr>
        </tbody>
    </table>
</div>

<!-- Create / Edit Parcel Modal -->
<div class="modal-overlay" id="parcelModal">
    <div class="modal-box modal-wide">
        <div class="modal-header">
            <h3 id="parcelModalTitle">New Parcel</h3>
            <button class="modal-close" onclick="closeModal('parcelModal')">&times;</button>
        </div>
        <form id="parcelForm">
            <div class="modal-body">
                <input type="hidden" id="parcelId" name="parcel_id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Sender Name</label>
                        <input type="text" name="sender_name" id="senderName" required>
                    </div>
                    <div class="form-group">
                        <label>Sender Phone</label>
                        <input type="tel" name="sender_phone" id="senderPhone" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Sender Address</label>
                    <input type="text" name="sender_address" id="senderAddress" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Receiver Name</label>
                        <input type="text" name="receiver_name" id="receiverName" required>
                    </div>
                    <div class="form-group">
                        <label>Receiver Phone</label>
                        <input type="tel" name="receiver_phone" id="receiverPhone" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Receiver Address</label>
                    <input type="text" name="receiver_address" id="receiverAddress" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Parcel Description</label>
                        <input type="text" name="parcel_description" id="parcelDescription" placeholder="e.g. Documents, 1 box">
                    </div>
                    <div class="form-group">
                        <label>Weight (kg)</label>
                        <input type="number" step="0.01" min="0" name="weight_kg" id="weightKg">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>COD Amount (RM)</label>
                        <input type="number" step="0.01" min="0" name="cod_amount" id="codAmount" value="0">
                    </div>
                    <div class="form-group">
                        <label>Assign Rider</label>
                        <select name="rider_id" id="riderSelect">
                            <option value="">-- Unassigned --</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('parcelModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="parcelSubmitBtn">Save Parcel</button>
            </div>
        </form>
    </div>
</div>

<!-- Parcel Detail / Proof Modal -->
<div class="modal-overlay" id="parcelDetailModal">
    <div class="modal-box modal-wide">
        <div class="modal-header">
            <h3>Parcel Details</h3>
            <button class="modal-close" onclick="closeModal('parcelDetailModal')">&times;</button>
        </div>
        <div class="modal-body" id="parcelDetailBody">Loading...</div>
    </div>
</div>

<?php
$extraScripts = '<script src="' . BASE_URL . '/assets/js/parcels.js"></script>';
include __DIR__ . '/../includes/admin_footer.php';
?>
