const qrBox = document.querySelector('[data-card-url]');
if (qrBox) {
    qrBox.innerHTML = window.AAIMakeQR(qrBox.dataset.cardUrl);
}
document.querySelector('[data-print-card]')?.addEventListener('click', () => window.print());
