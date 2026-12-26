// SPDX-License-Identifier: AGPL-3.0-or-later

import { loadState } from '@nextcloud/initial-state'

const basePath = loadState('cinny', 'base_path')
const ssoInIframe = loadState('cinny', 'sso_in_iframe')
const iframe = document.getElementById('cinny-iframe')

const SSO_PATH = /\/_matrix\/client\/[^/]+\/login\/(sso|cas)\/redirect/

/**
 * Show the current location of Cinny in the address bar
 */
function updateLocation() {
	const { hash } = iframe.contentWindow.location
	if (hash !== window.location.hash && !hash.includes('loginToken=')) {
		window.history.replaceState(window.history.state, '', hash || window.location.pathname)
	}
}

/**
 * Identity providers usually refuse to be shown in an iframe, so leave
 * Nextcloud for the login. StaticController::index() leads back here.
 *
 * @param {MouseEvent} event click inside of the iframe
 */
function openSsoInTopWindow(event) {
	const link = event.target.closest?.('a[href]')
	if (link && SSO_PATH.test(link.href)) {
		event.preventDefault()
		window.location.assign(link.href)
	}
}

/**
 * Cinny shows unread messages in its favicon
 */
function updateFavicon() {
	const { href } = iframe.contentDocument.getElementById('favicon')
	document.querySelectorAll('link[rel~="icon"]').forEach((link) => {
		link.href = href
	})
}

iframe.addEventListener('load', () => {
	const cinny = iframe.contentWindow
	try {
		// eslint-disable-next-line no-unused-expressions
		cinny.location.href
	} catch {
		// SSO login page of another origin
		return
	}
	if (!cinny.location.pathname.startsWith(basePath)) {
		// The Nextcloud session has expired and the iframe shows the login page
		window.location.reload()
		return
	}

	// The router of Cinny uses the history API, which does not cause events
	for (const method of ['pushState', 'replaceState']) {
		const original = cinny.history[method]
		cinny.history[method] = function(...args) {
			original.apply(this, args)
			updateLocation()
		}
	}
	cinny.addEventListener('popstate', updateLocation)
	updateLocation()

	if (!ssoInIframe) {
		cinny.document.addEventListener('click', openSsoInTopWindow, true)
	}

	const favicon = cinny.document.getElementById('favicon')
	if (favicon) {
		new cinny.MutationObserver(updateFavicon).observe(favicon, { attributeFilter: ['href'] })
	}
})

window.addEventListener('hashchange', () => {
	if (iframe.contentWindow.location.hash !== window.location.hash) {
		iframe.contentWindow.location.hash = window.location.hash
	}
})

const loginToken = new URLSearchParams(window.location.search).get('loginToken')
const query = loginToken ? '?' + new URLSearchParams({ loginToken }) : ''
iframe.src = basePath + query + window.location.hash
if (query) {
	window.history.replaceState(window.history.state, '', window.location.pathname)
}
