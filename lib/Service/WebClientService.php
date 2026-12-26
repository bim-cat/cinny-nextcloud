<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cinny\Service;

use OCA\Cinny\AppInfo\Application;
use OCP\IURLGenerator;

class WebClientService {
	public const ROOT = __DIR__ . '/../../3rdparty/cinny';

	public function __construct(
		private IURLGenerator $urlGenerator,
	) {
	}

	/**
	 * Path under which Cinny is served, with a trailing slash.
	 *
	 * Always contains index.php: with pretty URLs enabled, Nextcloud's .htaccess
	 * does not pass URLs ending in .js, .wasm, .ogg etc. on to PHP.
	 */
	public function getBasePath(): string {
		return $this->urlGenerator->getWebroot() . '/index.php/apps/' . Application::APP_ID . '/web/';
	}
}
