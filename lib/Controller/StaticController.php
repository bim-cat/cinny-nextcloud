<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cinny\Controller;

use OCA\Cinny\AppInfo\Application;
use OCA\Cinny\Service\WebClientService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\EmptyContentSecurityPolicy;
use OCP\AppFramework\Http\FeaturePolicy;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;
use OCP\IURLGenerator;

/**
 * Serves the Cinny build in 3rdparty/cinny.
 */
class StaticController extends Controller {
	/** Placeholder set in scripts/build-cinny.sh */
	private const BASE_PLACEHOLDER = '/__CINNY_BASE__/';

	private const MIME_TYPES = [
		'css' => 'text/css; charset=utf-8',
		'html' => 'text/html; charset=utf-8',
		'ico' => 'image/x-icon',
		'jpg' => 'image/jpeg',
		'js' => 'text/javascript; charset=utf-8',
		'json' => 'application/json; charset=utf-8',
		'mjs' => 'text/javascript; charset=utf-8',
		'mp3' => 'audio/mpeg',
		'ogg' => 'audio/ogg',
		'png' => 'image/png',
		'svg' => 'image/svg+xml',
		'ttf' => 'font/ttf',
		'wasm' => 'application/wasm',
		'woff' => 'font/woff',
		'woff2' => 'font/woff2',
	];

	private const REWRITTEN_TYPES = ['css', 'html', 'js', 'mjs'];

	public function __construct(
		IRequest $request,
		private IURLGenerator $urlGenerator,
		private WebClientService $webClient,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): Response {
		// Opened outside of the iframe, usually when returning from an SSO login.
		// The browser carries the URL fragment over to the redirect target.
		if ($this->request->getHeader('Sec-Fetch-Dest') === 'document') {
			$url = $this->urlGenerator->linkToRouteAbsolute('cinny.app.index');
			$loginToken = $this->request->getParam('loginToken');
			if (is_string($loginToken)) {
				$url .= '?' . http_build_query(['loginToken' => $loginToken]);
			}
			return new RedirectResponse($url);
		}

		return $this->file('index.html');
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function file(string $path): Response {
		$root = realpath(WebClientService::ROOT);
		$file = realpath(WebClientService::ROOT . '/' . $path);
		if ($root === false || $file === false || !is_file($file) || !str_starts_with($file, $root . '/')) {
			return new Response(Http::STATUS_NOT_FOUND);
		}

		$extension = pathinfo($file, PATHINFO_EXTENSION);
		$headers = [
			'Content-Type' => self::MIME_TYPES[$extension] ?? 'application/octet-stream',
			'X-Content-Type-Options' => 'nosniff',
		];

		if (in_array($extension, self::REWRITTEN_TYPES, true)) {
			$content = str_replace(self::BASE_PLACEHOLDER, $this->webClient->getBasePath(), file_get_contents($file));
			$response = new DataDisplayResponse($content, Http::STATUS_OK, $headers);
		} else {
			$response = new StreamResponse($file, Http::STATUS_OK, $headers);
		}

		if (str_contains($file, '/assets/')) {
			// The file names contain a hash of the content
			$response->cacheFor(365 * 24 * 3600, false, true);
		} elseif ($extension !== 'html' && basename($file) !== 'sw.js') {
			$response->cacheFor(3600);
		}

		$response->setContentSecurityPolicy($this->getContentSecurityPolicy());

		$featurePolicy = new FeaturePolicy();
		$featurePolicy->addAllowedCameraDomain('\'self\'');
		$featurePolicy->addAllowedMicrophoneDomain('\'self\'');
		$response->setFeaturePolicy($featurePolicy);

		return $response;
	}

	/**
	 * Public, as Element Call requests its translations without cookies.
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	public function callTranslation(string $name): Response {
		return $this->file('public/element-call/assets/' . $name . '.json');
	}

	/**
	 * Unlike ContentSecurityPolicy, an EmptyContentSecurityPolicy is not merged
	 * with Nextcloud's default policy, whose nonce and 'strict-dynamic' would
	 * block the scripts of Cinny.
	 */
	private function getContentSecurityPolicy(): EmptyContentSecurityPolicy {
		$csp = new EmptyContentSecurityPolicy();
		$csp->addAllowedScriptDomain('\'self\'');
		$csp->allowEvalWasm();
		$csp->addAllowedStyleDomain('\'self\'');
		$csp->allowInlineStyle();
		$csp->addAllowedFontDomain('\'self\'');
		$csp->addAllowedFontDomain('data:');
		$csp->addAllowedFrameDomain('\'self\'');
		$csp->addAllowedFrameDomain('blob:');
		$csp->addAllowedFrameAncestorDomain('\'self\'');
		$csp->addAllowedWorkerSrcDomain('\'self\'');
		$csp->addAllowedWorkerSrcDomain('blob:');
		$csp->addAllowedFormActionDomain('\'self\'');

		// Any homeserver, including its media and call servers
		foreach (['*', 'data:', 'blob:'] as $source) {
			$csp->addAllowedConnectDomain($source);
			$csp->addAllowedImageDomain($source);
			$csp->addAllowedMediaDomain($source);
		}
		$csp->addAllowedConnectDomain('ws:');
		$csp->addAllowedConnectDomain('wss:');

		return $csp;
	}
}
