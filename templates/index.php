<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

use OCA\Cinny\AppInfo\Application;
use OCP\Util;

Util::addScript(Application::APP_ID, 'cinny-main');
Util::addStyle(Application::APP_ID, 'main');
?>

<iframe id="cinny-iframe" title="BC Chat" allow="camera; microphone; display-capture; autoplay; fullscreen; clipboard-read; clipboard-write"></iframe>
