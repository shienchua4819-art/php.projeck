/**
 * GPS tracking + camera capture module.
 * Exposes window.RiderTracking, used by rider.js.
 */

const RiderTracking = (() => {
    let watchId = null;
    let sendTimer = null;
    let lastPosition = null;
    let onUpdateCallback = null;

    /**
     * Starts watching the device position and pushing it to the server
     * every LOCATION_UPDATE_INTERVAL seconds (a timer is used instead of
     * sending on every watchPosition callback, since that can fire very
     * frequently and would flood the API).
     */
    function start(intervalSeconds, onUpdate) {
        if (!('geolocation' in navigator)) {
            showToast('This device does not support GPS location.', 'error');
            return false;
        }

        onUpdateCallback = onUpdate || null;

        watchId = navigator.geolocation.watchPosition(
            (position) => {
                lastPosition = position;
                if (onUpdateCallback) onUpdateCallback(position);
            },
            (error) => {
                console.error('Geolocation error:', error.message);
                showToast('Unable to read GPS location: ' + error.message, 'error');
            },
            { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
        );

        sendTimer = setInterval(() => {
            if (lastPosition) pushLocationToServer(lastPosition);
        }, intervalSeconds * 1000);

        // Send one reading immediately instead of waiting for the first interval tick.
        navigator.geolocation.getCurrentPosition(
            (position) => {
                lastPosition = position;
                if (onUpdateCallback) onUpdateCallback(position);
                pushLocationToServer(position);
            },
            () => {},
            { enableHighAccuracy: true, timeout: 15000 }
        );

        return true;
    }

    function stop() {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        if (sendTimer !== null) {
            clearInterval(sendTimer);
            sendTimer = null;
        }
        lastPosition = null;
    }

    async function pushLocationToServer(position) {
        try {
            const result = await apiPostJson(APP_BASE_URL + '/api/update_location.php', {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: position.coords.accuracy,
            });
            if (!result.success) {
                console.warn('Location update rejected:', result.message);
            }
        } catch (err) {
            console.error('Failed to push location:', err);
        }
    }

    function isActive() {
        return watchId !== null;
    }

    return { start, stop, isActive };
})();

/**
 * Camera capture helper used on the parcel status update screen.
 * Opens the device camera (rear-facing on mobile) into a <video> element
 * and can snapshot a frame into a compressed JPEG Blob.
 */
const CameraCapture = (() => {
    let stream = null;

    async function open(videoElement) {
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' },
                audio: false,
            });
            videoElement.srcObject = stream;
            await videoElement.play();
            return true;
        } catch (err) {
            showToast('Could not access camera: ' + err.message, 'error');
            return false;
        }
    }

    function close() {
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
    }

    /**
     * Grabs the current video frame, downsizes it (max 1280px on the
     * long edge) and compresses it to JPEG before it ever touches the
     * network — this is the "compress image before upload" requirement.
     */
    function captureCompressed(videoElement, maxDimension = 1280, quality = 0.75) {
        const canvas = document.createElement('canvas');
        let { videoWidth: w, videoHeight: h } = videoElement;

        if (w > h && w > maxDimension) {
            h = Math.round((h * maxDimension) / w);
            w = maxDimension;
        } else if (h > maxDimension) {
            w = Math.round((w * maxDimension) / h);
            h = maxDimension;
        }

        canvas.width = w;
        canvas.height = h;
        canvas.getContext('2d').drawImage(videoElement, 0, 0, w, h);

        return new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), 'image/jpeg', quality);
        });
    }

    /** Compresses an existing image file (e.g. from a gallery <input type=file>). */
    function compressFile(file, maxDimension = 1280, quality = 0.75) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            const reader = new FileReader();

            reader.onload = (e) => { img.src = e.target.result; };
            reader.onerror = reject;

            img.onload = () => {
                let w = img.width;
                let h = img.height;

                if (w > h && w > maxDimension) {
                    h = Math.round((h * maxDimension) / w);
                    w = maxDimension;
                } else if (h > maxDimension) {
                    w = Math.round((w * maxDimension) / h);
                    h = maxDimension;
                }

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                canvas.toBlob((blob) => resolve(blob), 'image/jpeg', quality);
            };

            reader.readAsDataURL(file);
        });
    }

    return { open, close, captureCompressed, compressFile };
})();
