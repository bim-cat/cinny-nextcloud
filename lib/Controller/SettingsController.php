<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cinny\Controller;

use InvalidArgumentException;
use OCA\Cinny\AppInfo\Application;
use OCA\Cinny\Service\SettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private SettingsService $settings,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Only for admins, as there is no NoAdminRequired attribute.
	 *
	 * @param array<string, mixed> $settings
	 */
	public function save(array $settings): JSONResponse {
		try {
			$this->settings->save($settings);
		} catch (InvalidArgumentException $e) {
			return new JSONResponse(['invalid' => $e->getMessage()], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		return new JSONResponse($this->settings->getAll());
	}
}
