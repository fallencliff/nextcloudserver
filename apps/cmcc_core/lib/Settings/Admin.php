<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Settings;

use OCA\CmccCore\AppInfo\Application;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IConfig;
use OCP\Settings\ISettings;

class Admin implements ISettings {
	public function __construct(
		private readonly IConfig $config,
	) {
	}

	#[\Override]
	public function getForm() {
		$parameters = [
			'backend_enabled' => $this->config->getAppValue(Application::APP_ID, 'backend_enabled', 'no'),
			'base_url' => $this->config->getAppValue(Application::APP_ID, 'base_url', ''),
			'webhook_secret_set' => $this->config->getAppValue(Application::APP_ID, 'webhook_secret', '') !== '',
		];
		return new TemplateResponse(Application::APP_ID, 'admin', $parameters, 'blank');
	}

	#[\Override]
	public function getSection() {
		return Application::APP_ID;
	}

	#[\Override]
	public function getPriority() {
		return 50;
	}
}
