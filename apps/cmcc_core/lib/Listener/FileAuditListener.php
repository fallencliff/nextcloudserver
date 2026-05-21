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
use OCP\Files\Events\Node\NodeCreatedEvent;
use OCP\Files\Events\Node\NodeDeletedEvent;
use OCP\Files\Events\Node\NodeWrittenEvent;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * Forwards file-level events to the corporate audit pipeline.
 *
 * For now this only writes structured log records; swap the logger call for an
 * HTTP shipper or a Kafka producer when the audit ingestion endpoint is known.
 *
 * @template-implements IEventListener<NodeCreatedEvent|NodeWrittenEvent|NodeDeletedEvent>
 */
class FileAuditListener implements IEventListener {

	public function __construct(
		private readonly LoggerInterface $logger,
		private readonly IUserSession $userSession,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		$node = match (true) {
			$event instanceof NodeCreatedEvent,
			$event instanceof NodeWrittenEvent,
			$event instanceof NodeDeletedEvent => $event->getNode(),
			default => null,
		};
		if ($node === null) {
			return;
		}

		$action = match (true) {
			$event instanceof NodeCreatedEvent => 'file.created',
			$event instanceof NodeWrittenEvent => 'file.written',
			$event instanceof NodeDeletedEvent => 'file.deleted',
		};

		$this->logger->info('cmcc-audit', [
			'app' => Application::APP_ID,
			'action' => $action,
			'actor' => $this->userSession->getUser()?->getUID(),
			'path' => $node->getPath(),
			'size' => method_exists($node, 'getSize') ? $node->getSize() : null,
			'mtime' => $node->getMTime(),
		]);
	}
}
