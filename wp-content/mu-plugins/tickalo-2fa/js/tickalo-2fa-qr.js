/**
 * Renders the 2FA setup QR code in the browser (the secret never leaves the page).
 * Depends on js/qrcode.js (qrcode-generator 1.4.4, MIT).
 */
(function () {
	var CELL_SIZE = 5;
	var MARGIN = 4 * CELL_SIZE;
	var container = document.getElementById('tickalo-2fa-qr');

	if (!container || typeof qrcode !== 'function') {
		return;
	}

	var qr = qrcode(0, 'M'); // 0 = automatic size, M = medium error correction.
	qr.addData(container.getAttribute('data-uri'));
	qr.make();
	container.innerHTML = qr.createSvgTag(CELL_SIZE, MARGIN);
})();
