<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Service;

use OCA\CmccCore\AppInfo\Application;
use OCP\IGroupManager;
use OCP\IUserManager;
use Psr\Log\LoggerInterface;

/**
 * High-level lifecycle operations. The two entry points are:
 *
 *  - Push: {@see SyncController} receives a webhook from upstream and calls one
 *    of the upsert / disable / delete methods.
 *  - Pull: {@see \OCA\CmccCore\Command\Sync} reconciles the whole tree by
 *    iterating over {@see IdmClient::listAll()}.
 *
 * The methods deliberately keep wide signatures (array $payload) so they can
 * absorb whatever schema the upstream IdM will use, without leaking it into the
 * rest of Nextcloud.
 */
class SyncService {

	public function __construct(
		private readonly IUserManager $userManager,
		private readonly IGroupManager $groupManager,
		private readonly IdmClient $idm,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * @param array{uid?:string, displayName?:string, email?:string, groups?:list<string>, enabled?:bool} $payload
	 */
	public function upsertUser(array $payload): void {
		$uid = (string)($payload['uid'] ?? '');
		if ($uid === '') {
			$this->logger->warning('cmcc_core upsertUser called without uid', ['app' => Application::APP_ID]);
			return;
		}

		$user = $this->userManager->get($uid);
		if ($user === null) {
			// TODO Decide creation strategy.
			//
			// Option A (recommended): keep the CMCC IdM backend as the only
			// source of truth. Then *do not* create users locally here; let
			// them appear on first login via CmccUserBackend::userExists().
			//
			// Option B (push-create): create a local mirror by calling
			// $this->userManager->createUser($uid, bin2hex(random_bytes(24)))
			// and accept that passwords live in Nextcloud's DB.
			$this->logger->info('cmcc_core upsertUser: user not found locally; deferring to backend', [
				'app' => Application::APP_ID,
				'uid' => $uid,
			]);
			return;
		}

		if (isset($payload['displayName'])) {
			$user->setDisplayName((string)$payload['displayName']);
		}
		if (isset($payload['email'])) {
			$user->setEMailAddress((string)$payload['email']);
		}
		if (array_key_exists('enabled', $payload)) {
			$user->setEnabled((bool)$payload['enabled']);
		}
		if (isset($payload['groups']) && is_array($payload['groups'])) {
			$this->reconcileGroups($uid, array_values(array_map('strval', $payload['groups'])));
		}
	}

	public function disableUser(string $uid): void {
		$user = $this->userManager->get($uid);
		if ($user !== null) {
			$user->setEnabled(false);
		}
	}

	public function deleteUser(string $uid): void {
		$user = $this->userManager->get($uid);
		if ($user !== null) {
			$user->delete();
		}
	}

	/**
	 * @param array{gid?:string, displayName?:string, parent?:string} $payload
	 */
	public function upsertOrgUnit(array $payload): void {
		$gid = (string)($payload['gid'] ?? '');
		if ($gid === '') {
			return;
		}
		if (!$this->groupManager->groupExists($gid)) {
			$this->groupManager->createGroup($gid);
		}
		// TODO Sync displayName / parent into a sidecar table once the org-tree
		// model is finalised. The flat Group object on its own cannot carry it.
	}

	/**
	 * @return array<string,int>
	 */
	public function reconcileAll(): array {
		$counters = ['user' => 0, 'org' => 0];
		foreach ($this->idm->listAll() as $item) {
			switch ($item['type'] ?? null) {
				case 'user':
					$this->upsertUser($item['payload'] ?? []);
					$counters['user']++;
					break;
				case 'org':
					$this->upsertOrgUnit($item['payload'] ?? []);
					$counters['org']++;
					break;
			}
		}
		return $counters;
	}

	/**
	 * @param list<string> $desired
	 */
	private function reconcileGroups(string $uid, array $desired): void {
		$user = $this->userManager->get($uid);
		if ($user === null) {
			return;
		}
		$current = array_map(
			static fn ($g) => $g->getGID(),
			$this->groupManager->getUserGroups($user),
		);
		foreach (array_diff($desired, $current) as $add) {
			$group = $this->groupManager->get($add) ?? $this->groupManager->createGroup($add);
			$group?->addUser($user);
		}
		foreach (array_diff($current, $desired) as $remove) {
			$this->groupManager->get($remove)?->removeUser($user);
		}
	}
}
