/* global wosstAdmin */
/**
 * Customer message box: switch message and language, live preview for
 * unsaved tracking fields, SMS counter, Copy / WhatsApp / SMS buttons and
 * optional "sent" order notes. No dependencies.
 */
(function () {
	'use strict';

	var box = document.querySelector('.wosst');
	if (!box || typeof wosstAdmin === 'undefined') {
		return;
	}

	var GSM = '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
	var GSM_EXT = '^{}\\[~]|€\f';

	var messages = JSON.parse(box.getAttribute('data-messages') || '{}');
	var phone = box.getAttribute('data-phone') || '';
	var orderId = box.getAttribute('data-order-id');
	var typeSelect = box.querySelector('.wosst-type');
	var langSelect = box.querySelector('.wosst-language');
	var preview = box.querySelector('.wosst-preview');
	var counter = box.querySelector('.wosst-counter');
	var editedNote = box.querySelector('.wosst-edited');
	var copyButton = box.querySelector('.wosst-copy');
	var whatsapp = box.querySelector('.wosst-whatsapp');
	var sms = box.querySelector('.wosst-sms');
	var edited = false;
	var timer = null;

	// Same rules as MessageLength.php: GSM-7 160/153, otherwise UCS-2 70/67.
	function analyze(text) {
		var chars = Array.from(text);
		var gsm = true;
		var widths = [];
		for (var i = 0; i < chars.length; i++) {
			if (GSM.indexOf(chars[i]) !== -1) {
				widths.push(1);
			} else if (GSM_EXT.indexOf(chars[i]) !== -1) {
				widths.push(2);
			} else {
				gsm = false;
				break;
			}
		}
		if (!gsm) {
			widths = chars.map(function (ch) { return ch.length; });
		}
		var units = widths.reduce(function (sum, width) { return sum + width; }, 0);
		var single = gsm ? 160 : 70;
		var multi = gsm ? 153 : 67;
		var segments = units > 0 ? 1 : 0;
		if (units > single) {
			// A two-unit character is never split between parts.
			var used = 0;
			widths.forEach(function (width) {
				if (used + width > multi) {
					segments += 1;
					used = 0;
				}
				used += width;
			});
		}
		return { encoding: gsm ? 'GSM-7' : 'UCS-2', characters: units, segments: segments };
	}

	function format(template, values) {
		return template.replace(/%(\d)\$[sd]/g, function (match, n) {
			return values[Number(n) - 1];
		});
	}

	function updateLinks() {
		var text = preview.value;
		var digits = phone.replace(/\D+/g, '');
		whatsapp.href = 'https://wa.me/' + digits + '?text=' + encodeURIComponent(text);
		sms.href = 'sms:' + (digits ? '+' + digits : '') + '?&body=' + encodeURIComponent(text);
		var info = analyze(text);
		counter.textContent = format(wosstAdmin.i18n.counter, [info.characters, info.segments, info.encoding]);
		counter.classList.toggle('is-long', info.segments > 2);
	}

	function showMessage() {
		var lang = langSelect.value;
		var type = typeSelect.value;
		preview.value = (messages[type] && messages[type][lang]) || '';
		preview.dir = lang === 'ur' ? 'rtl' : 'ltr';
		preview.lang = lang;
		edited = false;
		editedNote.hidden = true;
		updateLinks();
	}

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', wosstAdmin.nonce);
		body.append('order_id', orderId);
		Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
		return fetch(wosstAdmin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (response) { return response.json(); });
	}

	function refreshPreview() {
		var data = {};
		box.querySelectorAll('.wosst-field').forEach(function (field) {
			data[field.getAttribute('data-key')] = field.value;
		});
		post('wosst_preview', data).then(function (result) {
			if (!result || !result.success) {
				return;
			}
			messages = result.data.messages;
			if (!edited) {
				showMessage();
			}
		}).catch(function () {});
	}

	function logSent(channel) {
		post('wosst_log', { type: typeSelect.value, language: langSelect.value, channel: channel }).catch(function () {});
	}

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		return new Promise(function (resolve, reject) {
			preview.focus();
			preview.select();
			if (document.execCommand('copy')) {
				resolve();
			} else {
				reject(new Error('copy'));
			}
		});
	}

	typeSelect.addEventListener('change', showMessage);
	langSelect.addEventListener('change', showMessage);

	preview.addEventListener('input', function () {
		edited = true;
		editedNote.hidden = false;
		updateLinks();
	});

	box.querySelectorAll('.wosst-field').forEach(function (field) {
		field.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(refreshPreview, 400);
		});
	});

	copyButton.addEventListener('click', function () {
		copyText(preview.value).then(function () {
			copyButton.textContent = wosstAdmin.i18n.copied;
			setTimeout(function () { copyButton.textContent = wosstAdmin.i18n.copy; }, 1500);
			logSent('copy');
		}).catch(function () {
			window.alert(wosstAdmin.i18n.copyFailed);
		});
	});

	whatsapp.addEventListener('click', function () { logSent('whatsapp'); });
	sms.addEventListener('click', function () { logSent('sms'); });

	updateLinks();
})();
