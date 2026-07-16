<?php
require_once __DIR__ . '/../config/config.php';
requireRider();

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT availability_status FROM riders WHERE id = ?');
$stmt->execute([currentRiderId()]);
$riderStatus = $stmt->fetchColumn();

$pageTitle = 'My Parcels';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/rider_header.php';
?>

<div class="gps-card">
    <div class="gps-info">
        <div class="label">GPS Tracking</div>
        <div class="value" id="gpsStatusText">Waiting for location...</div>
    </div>
    <div class="gps-pulse inactive" id="gpsPulse"></div>
</div>

<div class="summary-row">
    <div class="summary-chip"><div class="num" id="pendingCount">0</div><div class="lbl">Pending</div></div>
    <div class="summary-chip"><div class="num" id="transitCount">0</div><div class="lbl">Out for Delivery</div></div>
</div>

<div id="parcelsList">
    <div class="empty-state">Loading your parcels...</div>
</div>

<!-- Status Update Modal -->
<div class="modal-overlay" id="statusModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="statusModalTitle">Update Parcel</h3>
            <button class="modal-close" onclick="closeStatusModal()">&times;</button>
        </div>
        <form id="statusForm">
            <div class="modal-body">
                <input type="hidden" id="statusParcelId" name="parcel_id">
                <div class="form-group">
                    <label>New Status</label>
                    <select id="statusSelect" name="status" onchange="toggleProofFields()">
                        <option value="out_for_delivery">Out for Delivery</option>
                        <option value="delivered">Delivered</option>
                        <option value="failed">Failed Delivery</option>
                    </select>
                </div>

                <div id="proofFields" style="display:none;">
                    <div class="form-group">
                        <label>Proof Photo</label>
                        <div class="camera-frame" id="cameraFrame" style="display:none;">
                            <video id="cameraVideo" autoplay playsinline muted></video>
                        </div>
                        <img id="capturedPreview" style="display:none; width:100%; border-radius:10px; margin-bottom:10px;">
                        <div class="camera-controls">
                            <button type="button" class="btn btn-outline btn-sm" id="openCameraBtn" onclick="startCamera()">&#128247; Open Camera</button>
                            <button type="button" class="btn btn-accent btn-sm" id="captureBtn" style="display:none;" onclick="capturePhoto()">Capture</button>
                            <button type="button" class="btn btn-outline btn-sm" id="retakeBtn" style="display:none;" onclick="retakePhoto()">Retake</button>
                        </div>
                        <label style="font-size:12px; color:var(--color-text-muted); display:block; margin-bottom:6px;">or upload from gallery</label>
                        <input type="file" id="galleryInput" accept="image/*" onchange="handleGalleryUpload(event)">
                    </div>
                    <div class="form-group">
                        <label>Delivery Remarks</label>
                        <textarea id="remarksInput" name="remarks" placeholder="e.g. Handed to receiver at front door"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeStatusModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="statusSubmitBtn">Update Status</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = '';
include __DIR__ . '/../includes/rider_footer.php';
?>
