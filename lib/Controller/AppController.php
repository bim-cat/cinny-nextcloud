<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cinny\Controller;

use OCA\Cinny\AppInfo\Application;
use OCA\Cinny\Service\SettingsService;
use OCA\Cinny\Service\WebClientService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\FeaturePolicy;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;

class AppController extends Controller {
	public function __construct(
		IRequest $request,
		private IInitialState $initialState,
		private SettingsService $settings,
		private WebClientService $webClient,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse {
		$settings = $this->settings->getAll();
		$this->initialState->provideInitialState('base_path', $this->webClient->getBasePath());
		$this->initialState->provideInitialState('sso_in_iframe', $settings['sso_in_iframe']);

		$csp = new ContentSecurityPolicy();
		$csp->addAllowedFrameDomain('\'self\'');
		if ($settings['sso_in_iframe']) {
			foreach ($settings['sso_frame_domains'] as $domain) {
				$csp->addAllowedFrameDomain($domain);
			}
		}

		$featurePolicy = new FeaturePolicy();
		$featurePolicy->addAllowedCameraDomain('\'self\'');
		$featurePolicy->addAllowedMicrophoneDomain('\'self\'');

		$response = new TemplateResponse(Application::APP_ID, 'index');
		$response->setContentSecurityPolicy($csp);
		$response->setFeaturePolicy($featurePolicy);
		return $response;
	}
}
