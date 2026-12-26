<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cinny\Listener;

use OCA\Cinny\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/**
 * Logging out of Nextcloud leads to the login page, where the script removes
 * the Matrix session from the browser.
 *
 * @template-implements IEventListener<Event>
 */
class LoginPageListener implements IEventListener {
	public function handle(Event $event): void {
		Util::addScript(Application::APP_ID, 'cinny-logout');
	}
}
