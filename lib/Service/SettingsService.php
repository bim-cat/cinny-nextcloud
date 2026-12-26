<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cinny\Service;

use InvalidArgumentException;
use JsonException;
use OCP\AppFramework\Services\IAppConfig;
use stdClass;

class SettingsService {
	public const DEFAULTS = [
		'homeservers' => ['matrix.org'],
		'allow_custom_homeservers' => true,
		'featured_as_default' => false,
		'featured_spaces' => [],
		'featured_rooms' => [],
		'featured_servers' => ['matrix.org'],
		'email_notifications' => true,
		'sso_in_iframe' => false,
		'sso_frame_domains' => [],
		'custom_json' => '',
	];

	private const HOST = '(\[[0-9a-fA-F:.]+\]|[a-zA-Z0-9.-]+)(:\d{1,5})?';

	private const LIST_PATTERNS = [
		'homeservers' => '~^(https?://' . self::HOST . '(/[^\s?#]*)?|' . self::HOST . ')$~D',
		'featured_spaces' => '~^[#!]\S+$~D',
		'featured_rooms' => '~^[#!]\S+$~D',
		'featured_servers' => '~^' . self::HOST . '$~D',
		// These end up in the Content-Security-Policy header
		'sso_frame_domains' => '~^(https?://)?(\*\.)?' . self::HOST . '$~D',
	];

	public function __construct(
		private IAppConfig $config,
	) {
	}

	/**
	 * @return array<string, bool|string|list<string>>
	 */
	public function getAll(): array {
		$settings = [];
		foreach (self::DEFAULTS as $key => $default) {
			$settings[$key] = match (true) {
				is_bool($default) => $this->config->getAppValueBool($key, $default),
				is_array($default) => $this->config->getAppValueArray($key, $default),
				default => $this->config->getAppValueString($key, $default),
			};
		}
		return $settings;
	}

	/**
	 * Validates all given settings before storing any of them.
	 *
	 * @param array<string, mixed> $settings
	 * @throws InvalidArgumentException with the name of the invalid setting as message
	 */
	public function save(array $settings): void {
		$valid = [];
		foreach ($settings as $key => $value) {
			$valid[$key] = $this->validate((string)$key, $value);
		}

		foreach ($valid as $key => $value) {
			match (true) {
				is_bool($value) => $this->config->setAppValueBool($key, $value),
				is_array($value) => $this->config->setAppValueArray($key, $value),
				default => $this->config->setAppValueString($key, $value),
			};
		}
	}

	/**
	 * @return array<string, mixed>|stdClass the content of Cinny's config.json
	 */
	public function getClientConfig(): array|stdClass {
		// Works without rewrite rules and keeps characters like %2F out of the path
		$hashRouter = ['enabled' => true, 'basename' => '/'];

		$settings = $this->getAll();
		if ($settings['custom_json'] !== '') {
			$config = json_decode($settings['custom_json']);
			if ($config instanceof stdClass) {
				$config->hashRouter = $hashRouter;
				return $config;
			}
		}

		return [
			'defaultHomeserver' => 0,
			'homeserverList' => $settings['homeservers'],
			'allowCustomHomeservers' => $settings['allow_custom_homeservers'],
			'featuredCommunities' => [
				'openAsDefault' => $settings['featured_as_default'],
				'spaces' => $settings['featured_spaces'],
				'rooms' => $settings['featured_rooms'],
				'servers' => $settings['featured_servers'],
			],
			'hashRouter' => $hashRouter,
			'features' => [
				'emailNotifications' => $settings['email_notifications'],
			],
		];
	}

	/**
	 * @return bool|string|list<string>
	 */
	private function validate(string $key, mixed $value): bool|string|array {
		$default = self::DEFAULTS[$key] ?? throw new InvalidArgumentException($key);
		if (gettype($value) !== gettype($default)) {
			throw new InvalidArgumentException($key);
		}

		if (is_array($value)) {
			foreach ($value as $entry) {
				if (!is_string($entry) || preg_match(self::LIST_PATTERNS[$key], $entry) !== 1) {
					throw new InvalidArgumentException($key);
				}
			}
			$value = array_values(array_unique($value));
			if ($key === 'homeservers' && $value === []) {
				throw new InvalidArgumentException($key);
			}
		}

		if ($key === 'custom_json' && $value !== '') {
			try {
				$config = json_decode($value, flags: JSON_THROW_ON_ERROR);
			} catch (JsonException) {
				throw new InvalidArgumentException($key);
			}
			if (!$config instanceof stdClass) {
				throw new InvalidArgumentException($key);
			}
		}

		return $value;
	}
}
