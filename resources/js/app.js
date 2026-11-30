import './bootstrap';
import './datatables';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// QR code untuk invoice (render ke <canvas data-qr-value>, ukuran mengikuti container)
import QRCode from 'qrcode';

document.querySelectorAll('canvas[data-qr-value]').forEach((canvas) => {
    const size = Math.max(96, Math.min(400, canvas.parentElement?.clientWidth ?? 200));
    QRCode.toCanvas(canvas, canvas.dataset.qrValue, {
        width: size,
        margin: 1,
        color: { dark: '#000000', light: '#ffffff' },
    }).catch(() => {});
});
