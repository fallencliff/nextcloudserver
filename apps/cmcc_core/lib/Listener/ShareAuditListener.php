<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Listener;

use OCA\CmccCore\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Share\Events\ShareCreatedEvent;
use OCP\Share\Events\ShareDeletedEvent;
use Psr\Log\LoggerInterface;

/**
 * @template-implements IEventListener<ShareCreatedEvent|ShareDeletedEvent>
 */
class ShareAuditListener implements IEventListener {

	public function __construct(
		private readonly LoggerInterface $logger,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if (!$event instanceof ShareCreatedEvent && !$event instanceof ShareDeletedEvent) {
			return;
		}
		$share = $event->getShare();
		$this->logger->info('cmcc-audit', [
			'app' => Application::APP_ID,
			'action' => $event instanceof ShareCreatedEvent ? 'share.created' : 'share.deleted',
			'sharedBy' => $share->getSharedBy(),
			'sharedWith' => $share->getSharedWith(),
			'shareType' => $share->getShareType(),
			'permissions' => $share->getPermissions(),
			'nodePath' => $share->getNode()?->getPath(),
		]);
	}
}
