<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

return [
	'routes' => [
		['name' => 'app#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'static#index', 'url' => '/web/', 'verb' => 'GET'],
		['name' => 'config#config', 'url' => '/web/config.json', 'verb' => 'GET'],
		['name' => 'static#callTranslation', 'url' => '/web/public/element-call/assets/{name}.json', 'verb' => 'GET', 'requirements' => ['name' => '[\w-]+']],
		['name' => 'static#file', 'url' => '/web/{path}', 'verb' => 'GET', 'requirements' => ['path' => '.+']],
		['name' => 'settings#save', 'url' => '/settings', 'verb' => 'PUT'],
	],
];
