<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\AppInfo;

use OCA\CmccCore\Backend\CmccGroupBackend;
use OCA\CmccCore\Backend\CmccUserBackend;
use OCA\CmccCore\Listener\FileAuditListener;
use OCA\CmccCore\Listener\ShareAuditListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Files\Events\Node\NodeCreatedEvent;
use OCP\Files\Events\Node\NodeDeletedEvent;
use OCP\Files\Events\Node\NodeWrittenEvent;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCP\Share\Events\ShareCreatedEvent;
use OCP\Share\Events\ShareDeletedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'cmcc_core';

	/**
	 * Config key that toggles the custom user/group backend.
	 * Disabled by default so the scaffold can be installed without breaking login
	 * on a fresh environment. Flip via:
	 *   ./occ config:app:set cmcc_core backend_enabled --value=yes
	 */
	public const CFG_BACKEND_ENABLED = 'backend_enabled';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		// Audit listeners are always wired; they currently log only.
		// Replace with a Kafka/HTTP shipper inside the listener body.
		$context->registerEventListener(NodeCreatedEvent::class, FileAuditListener::class);
		$context->registerEventListener(NodeWrittenEvent::class, FileAuditListener::class);
		$context->registerEventListener(NodeDeletedEvent::class, FileAuditListener::class);
		$context->registerEventListener(ShareCreatedEvent::class, ShareAuditListener::class);
		$context->registerEventListener(ShareDeletedEvent::class, ShareAuditListener::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
		$context->injectFn($this->registerBackends(...));
	}

	private function registerBackends(
		IUserManager $userManager,
		IGroupManager $groupManager,
		\OCP\IConfig $config,
		CmccUserBackend $userBackend,
		CmccGroupBackend $groupBackend,
	): void {
		if ($config->getAppValue(self::APP_ID, self::CFG_BACKEND_ENABLED, 'no') !== 'yes') {
			return;
		}

		$userManager->registerBackend($userBackend);
		$groupManager->addBackend($groupBackend);
	}
}
