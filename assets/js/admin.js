(function () {
	'use strict';

	var removeForm = document.querySelector('[data-wenova-confirm-remove]');
	if (removeForm) {
		removeForm.addEventListener('submit', function (event) {
			var message =
				(window.wenovaLinkAdmin && window.wenovaLinkAdmin.removeKeyConfirm) ||
				'Remove the saved API Key from this site?';
			if (!window.confirm(message)) {
				event.preventDefault();
			}
		});
	}

	var form = document.querySelector('[data-wenova-send-form]');
	if (!form) {
		return;
	}

	var button = document.getElementById('wenova_link_send_button');
	var status = form.querySelector('.wenova-link-send-status');
	var submitted = false;
	var configured = !!(window.wenovaLinkAdmin && window.wenovaLinkAdmin.configured);
	var sendingLabel =
		(window.wenovaLinkAdmin && window.wenovaLinkAdmin.sendingLabel) || 'Sending…';

	if (button && !configured) {
		button.disabled = true;
	}

	form.addEventListener('submit', function (event) {
		if (!configured) {
			event.preventDefault();
			return;
		}

		if (submitted) {
			event.preventDefault();
			return;
		}

		submitted = true;
		form.classList.add('is-sending');

		if (button) {
			button.disabled = true;
		}

		if (status) {
			status.textContent = sendingLabel;
		}
	});
})();
