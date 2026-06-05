(function () {
	'use strict';

	var config = window.hjWhatsappTrackerConfig || {};

	if (!config.ajaxUrl || !config.nonce || !config.whatsappUrl) {
		return;
	}

	function incrementPageViews() {
		var nextCount = 1;

		try {
			nextCount = parseInt(window.localStorage.getItem('hjWhatsappTrackerPageViews') || '0', 10) + 1;
			window.localStorage.setItem('hjWhatsappTrackerPageViews', String(nextCount));
		} catch (error) {
			nextCount = 1;
		}

		return nextCount;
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

	function initWidget() {
		var widget = document.querySelector('[data-hj-whatsapp-widget]');
		var toggleButton;
		var popup;
		var closeButton;
		var openButton;
		var optinInput;
		var buttonDelay;
		var autoOpenDelay;
		var autoOpenPages;
		var isOpen = false;
		var pageViews;

		if (!widget || 'true' === widget.dataset.hjWhatsappTrackerBound) {
			return !!widget;
		}

		toggleButton = widget.querySelector('[data-hj-whatsapp-toggle]');
		popup = widget.querySelector('[data-hj-whatsapp-popup]');
		closeButton = widget.querySelector('[data-hj-whatsapp-close]');
		openButton = widget.querySelector('[data-hj-whatsapp-open]');
		optinInput = widget.querySelector('[data-hj-whatsapp-optin]');
		buttonDelay = parseInt(config.buttonDelay, 10);
		autoOpenDelay = parseInt(config.autoOpenDelay, 10);
		autoOpenPages = parseInt(config.autoOpenPages, 10);

		if (!toggleButton || !popup || !closeButton || !openButton) {
			return false;
		}

		widget.dataset.hjWhatsappTrackerBound = 'true';
		pageViews = incrementPageViews();
		window.hjWhatsappTrackerDebug = {
			initialized: true,
			boundAt: Date.now()
		};

		function setOpen(nextOpen) {
			isOpen = nextOpen;
			widget.classList.remove('has-notification');
			widget.classList.toggle('is-open', nextOpen);
			popup.hidden = !nextOpen;
			toggleButton.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
		}

		function hasHandledAutoOpen() {
			try {
				return '1' === window.sessionStorage.getItem('hjWhatsappTrackerAutoOpenHandled');
			} catch (error) {
				return false;
			}
		}

		function markAutoOpenHandled() {
			try {
				window.sessionStorage.setItem('hjWhatsappTrackerAutoOpenHandled', '1');
			} catch (error) {
				return;
			}
		}

		function updateOptinState() {
			if (!config.optinRequired || !optinInput) {
				return;
			}

			openButton.disabled = !optinInput.checked;
		}

		function revealWidget() {
			widget.classList.remove('is-pending');
		}

		function scheduleVisibility() {
			if (isNaN(buttonDelay) || buttonDelay <= 0) {
				revealWidget();
				return 0;
			}

			window.setTimeout(revealWidget, buttonDelay * 1000);
			return buttonDelay * 1000;
		}

		function maybeAutoOpen(revealDelayMs) {
			var waitMs;

			if (!config.autoOpenEnabled || hasHandledAutoOpen()) {
				return;
			}

			if (!isNaN(autoOpenPages) && autoOpenPages > 1 && pageViews < autoOpenPages) {
				return;
			}

			waitMs = Math.max(revealDelayMs, isNaN(autoOpenDelay) ? 0 : Math.max(0, autoOpenDelay) * 1000);

			window.setTimeout(function () {
				if (config.autoOpenNotification) {
					widget.classList.add('has-notification');
				} else if (!isOpen) {
					setOpen(true);
				}

				markAutoOpenHandled();
			}, waitMs);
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

			if (config.optinRequired && optinInput && !optinInput.checked) {
				updateOptinState();
				return;
			}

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
				updateOptinState();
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

		if (optinInput) {
			updateOptinState();
			optinInput.addEventListener('change', updateOptinState);
		}

		maybeAutoOpen(scheduleVisibility());

		return true;
	}

	function bootstrap(attempt) {
		if (initWidget() || attempt >= 10) {
			return;
		}

		window.setTimeout(function () {
			bootstrap(attempt + 1);
		}, 250);
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', function () {
			bootstrap(0);
		}, { once: true });
	} else {
		bootstrap(0);
	}

	window.addEventListener('load', function () {
		bootstrap(0);
	}, { once: true });
})();
