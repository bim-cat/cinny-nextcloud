// SPDX-License-Identifier: AGPL-3.0-or-later

// Logging out of Nextcloud redirects to /login?clear=1. Remove the Matrix
// session, so that the next user of this browser has no access to it.
// Database names: getSessionStoreName() in Cinny's src/client/sessions.ts
if (new URLSearchParams(window.location.search).has('clear')) {
	window.localStorage.removeItem('client-sessions')
	window.localStorage.removeItem('last-active-userId')

	const databases = await window.indexedDB.databases()
	for (const { name } of databases) {
		if (/^(client|crypto)@/.test(name)) {
			window.indexedDB.deleteDatabase(name)
		}
	}
}
