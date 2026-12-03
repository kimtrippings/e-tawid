<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071d22">
    <title>Boarding Scanner | E-tawid</title>
    <link rel="stylesheet" href="staff-scan-ui.css">
</head>
<body>
    <main>
        <h1>Boarding Scanner</h1>
        <?php if ($flash): ?>
            <div class="scan-result<?= !$flash['ok'] || $emailNoticeType === 'error' ? ' is-error' : '' ?>" role="status">
                <?= h($flash['text']) ?>
            </div>
        <?php endif; ?>
        <section class="camera-shell" aria-label="Passenger ticket QR camera scanner">
            <video id="camera" playsinline muted aria-label="Live camera view"></video>
            <div class="scan-frame" aria-hidden="true"></div>
            <div class="camera-state" id="cameraState" role="status" aria-live="polite">
                Starting camera…
            </div>
        </section>
        <form id="scanForm" method="post" hidden>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" id="scanCode" name="scan_code" value="">
        </form>
    </main>
    <script>
        (() => {
            const video = document.querySelector('#camera');
            const cameraState = document.querySelector('#cameraState');
            const scanForm = document.querySelector('#scanForm');
            const scanCode = document.querySelector('#scanCode');
            let cameraStream = null;
            let qrDetector = null;
            let scanning = false;
            let submitting = false;
            let frameScheduled = false;

            function setCameraState(message, state) {
                cameraState.textContent = message;
                cameraState.classList.toggle('is-ready', state === 'ready');
                cameraState.classList.toggle('is-error', state === 'error');
            }

            async function createQrDetector() {
                if ('BarcodeDetector' in window) {
                    try {
                        return new BarcodeDetector({ formats: ['qr_code'] });
                    } catch (error) {
                        console.warn('Native QR scanner is unavailable; loading fallback decoder.', error);
                    }
                }

                await new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js';
                    script.onload = resolve;
                    script.onerror = () => reject(new Error('QR decoder could not load.'));
                    document.head.append(script);
                });

                if (typeof window.jsQR !== 'function') {
                    throw new Error('QR decoder could not start.');
                }

                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d', { willReadFrequently: true });
                if (!context) {
                    throw new Error('This browser could not initialize the QR decoder.');
                }

                return {
                    async detect(source) {
                        if (!source.videoWidth || !source.videoHeight) return [];
                        canvas.width = source.videoWidth;
                        canvas.height = source.videoHeight;
                        context.drawImage(source, 0, 0, canvas.width, canvas.height);
                        const image = context.getImageData(0, 0, canvas.width, canvas.height);
                        const result = window.jsQR(
                            image.data,
                            image.width,
                            image.height,
                            { inversionAttempts: 'dontInvert' }
                        );
                        return result ? [{ rawValue: result.data }] : [];
                    },
                };
            }

            async function scanFrame() {
                if (!scanning || submitting || frameScheduled) return;
                frameScheduled = true;
                try {
                    if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
                        const codes = await qrDetector.detect(video);
                        const value = codes.find((code) => code.rawValue)?.rawValue;
                        if (value) {
                            submitting = true;
                            scanning = false;
                            scanCode.value = value;
                            setCameraState('Ticket detected. Updating passenger status…', 'ready');
                            cameraStream?.getTracks().forEach((track) => track.stop());
                            scanForm.requestSubmit();
                            return;
                        }
                    }
                } catch (error) {
                    console.warn('A camera frame could not be scanned; continuing.', error);
                } finally {
                    frameScheduled = false;
                }
                if (scanning) window.setTimeout(scanFrame, 120);
            }

            async function startScanner() {
                setCameraState('Starting camera…', 'loading');
                if (!navigator.mediaDevices?.getUserMedia) {
                    setCameraState('Camera requires HTTPS or localhost in this browser.', 'error');
                    return;
                }

                try {
                    qrDetector = await createQrDetector();
                    cameraStream = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: {
                            facingMode: { ideal: 'environment' },
                            width: { ideal: 1280 },
                            height: { ideal: 720 },
                        },
                    });
                    video.srcObject = cameraStream;
                    await video.play();
                    scanning = true;
                    setCameraState('Camera ready · Hold a passenger QR inside the frame', 'ready');
                    scanFrame();
                } catch (error) {
                    console.error('Could not start the boarding scanner:', error);
                    if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                        setCameraState('Camera permission is blocked. Allow camera access in your browser, then reload this page.', 'error');
                    } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                        setCameraState('No camera was found on this device.', 'error');
                    } else {
                        setCameraState(error.message || 'Camera could not start. Check camera access and reload this page.', 'error');
                    }
                }
            }

            window.addEventListener('pagehide', () => {
                scanning = false;
                cameraStream?.getTracks().forEach((track) => track.stop());
            });

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && scanning) scanFrame();
            });

            startScanner();
        })();
    </script>
</body>
</html>
