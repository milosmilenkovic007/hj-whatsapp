(function () {
	'use strict';

	var config = window.hjWhatsappTrackerConfig || {};
	var widget = document.querySelector('[data-hj-whatsapp-widget]');

	if (!widget || !config.ajaxUrl || !config.nonce || !config.whatsappUrl) {
		return;
	}

	var toggleButton = widget.querySelector('[data-hj-whatsapp-toggle]');
	var popup = widget.querySelector('[data-hj-whatsapp-popup]');
	var closeButton = widget.querySelector('[data-hj-whatsapp-close]');
	var openButton = widget.querySelector('[data-hj-whatsapp-open]');
	var isOpen = false;

	if (!toggleButton || !popup || !closeButton || !openButton) {
		return;
	}

	function setOpen(nextOpen) {
		isOpen = nextOpen;
		widget.classList.toggle('is-open', nextOpen);
		popup.hidden = !nextOpen;
		toggleButton.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
	}

	function collectUtmParams() {
		var searchParams = new URLSearchParams(window.location.search);
		var params = [];

		searchParams.forEach(function (value, key) {
			if (0 === key.toLowerCase().indexOf('utm_')) {
				params.push(key + '=' + value);
			}
		});

		return params.join('&');
	}

	function collectSourceData() {
		return {
			website_domain: window.location.hostname || '',
			page_url: window.location.href || '',
			page_title: document.title || '',
			referrer: document.referrer || '',
			utm_params: collectUtmParams(),
			client_time: new Date().toISOString(),
			user_agent: window.navigator.userAgent || ''
		};
	}

	function buildFormData(eventType, sourceData) {
		var formData = new FormData();
		formData.append('action', 'hj_track_whatsapp_click');
		formData.append('nonce', config.nonce);
		formData.append('event_type', eventType);

		Object.keys(sourceData).forEach(function (key) {
			formData.append(key, sourceData[key] || '');
		});

		return formData;
	}

	function sendTracking(eventType, sourceData) {
		return window.fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: buildFormData(eventType, sourceData),
			keepalive: 'icon_click' === eventType
		}).then(function (response) {
			if (!response.ok) {
				return null;
			}

			return response.json().catch(function () {
				return null;
			});
		}).catch(function () {
			return null;
		});
	}

	function waitForTracking(sourceData) {
		return new Promise(function (resolve) {
			var settled = false;
			var timeoutId = window.setTimeout(function () {
				if (settled) {
					return;
				}

				settled = true;
				resolve(null);
			}, 1500);

			sendTracking('open_chat', sourceData).then(function (result) {
				if (settled) {
					return;
				}

				settled = true;
				window.clearTimeout(timeoutId);
				resolve(result);
			});
		});
	}

	function openTargetWindow(pendingWindow, targetUrl) {
		if (pendingWindow && !pendingWindow.closed) {
			pendingWindow.opener = null;
			pendingWindow.location = targetUrl;
			return;
		}

		window.open(targetUrl, '_blank', 'noopener,noreferrer');
	}

	toggleButton.addEventListener('click', function () {
		var nextOpen = !isOpen;
		setOpen(nextOpen);

		if (nextOpen) {
			sendTracking('icon_click', collectSourceData());
		}
	});

	closeButton.addEventListener('click', function () {
		setOpen(false);
	});

	openButton.addEventListener('click', function (event) {
		event.preventDefault();

		var sourceData = collectSourceData();
		var pendingWindow = window.open('', '_blank', 'noopener,noreferrer');

		widget.classList.add('is-loading');
		openButton.disabled = true;

		waitForTracking(sourceData).then(function (result) {
			var targetUrl = config.whatsappUrl;

			if (result && result.success && result.data && result.data.whatsappUrl) {
				targetUrl = result.data.whatsappUrl;
			}

			openTargetWindow(pendingWindow, targetUrl);
			widget.classList.remove('is-loading');
			openButton.disabled = false;
			setOpen(false);
		});
	});

	document.addEventListener('click', function (event) {
		if (!isOpen || widget.contains(event.target)) {
			return;
		}

		setOpen(false);
	});

	document.addEventListener('keydown', function (event) {
		if ('Escape' === event.key && isOpen) {
			setOpen(false);
		}
	});
})();