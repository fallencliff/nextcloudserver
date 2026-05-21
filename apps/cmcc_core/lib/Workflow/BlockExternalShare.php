<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Workflow;

use OCA\CmccCore\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Share\Events\BeforeShareCreatedEvent;
use OCP\WorkflowEngine\IManager;
use OCP\WorkflowEngine\IOperation;
use OCP\WorkflowEngine\IRuleMatcher;

/**
 * Workflow operation that blocks a share-create operation when the file
 * matches admin-configured rules (e.g. a "Confidential" system tag).
 *
 * Register it from the workflowengine event:
 *   'OCP\WorkflowEngine\Events\RegisterOperationsEvent'
 * once the rules engine wiring is finalised. For the scaffold we just declare
 * the class; admins can opt-in from the Flow / Files Access Control UI.
 */
class BlockExternalShare implements IOperation {

	public function __construct(
		private readonly IL10N $l,
		private readonly IURLGenerator $urlGenerator,
	) {
	}

	#[\Override]
	public function getDisplayName(): string {
		return $this->l->t('CMCC: block external share');
	}

	#[\Override]
	public function getDescription(): string {
		return $this->l->t('Reject share creation when the file matches the configured rule (e.g. has the "Confidential" tag or lives under a restricted org unit).');
	}

	#[\Override]
	public function getIcon(): string {
		return $this->urlGenerator->imagePath('core', 'actions/password.svg');
	}

	#[\Override]
	public function isAvailableForScope(int $scope): bool {
		return $scope === IManager::SCOPE_ADMIN;
	}

	#[\Override]
	public function validateOperation(string $name, array $checks, string $operation): void {
		if (trim($name) === '') {
			throw new \UnexpectedValueException('Rule name is required.');
		}
	}

	#[\Override]
	public function onEvent(string $eventName, Event $event, IRuleMatcher $ruleMatcher): void {
		if (!$event instanceof BeforeShareCreatedEvent) {
			return;
		}
		$flows = $ruleMatcher->getFlows(false);
		if ($flows === []) {
			return;
		}
		$event->setError($this->l->t('Sharing this file is blocked by CMCC policy.'));
	}

	public static function appId(): string {
		return Application::APP_ID;
	}
}
