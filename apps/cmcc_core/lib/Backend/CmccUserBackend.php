<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Backend;

use OCA\CmccCore\AppInfo\Application;
use OCA\CmccCore\Service\IdmClient;
use OCP\User\Backend\ABackend;
use OCP\User\Backend\ICheckPasswordBackend;
use OCP\User\Backend\ICountUsersBackend;
use OCP\User\Backend\IGetDisplayNameBackend;
use Psr\Log\LoggerInterface;

/**
 * Scaffold user backend that delegates account lookup and password verification
 * to the corporate identity center (IdM) via {@see IdmClient}.
 *
 * IMPORTANT:
 * - This class is intentionally a thin shell. Replace the IdmClient calls with
 *   the actual upstream HTTP/LDAP/OIDC contract once the IdM API docs are available.
 * - When `cmcc_core` is run alongside `user_ldap` or `user_oidc`, decide on a
 *   single source of truth. Mixed backends create login ambiguity.
 */
class CmccUserBackend extends ABackend implements
	ICheckPasswordBackend,
	IGetDisplayNameBackend,
	ICountUsersBackend {

	public function __construct(
		private readonly IdmClient $idm,
		private readonly LoggerInterface $logger,
	) {
	}

	#[\Override]
	public function getBackendName(): string {
		return 'CMCC IdM';
	}

	#[\Override]
	public function checkPassword(string $loginName, string $password): string|false {
		// TODO Replace with the real IdM authentication contract.
		// Expected to return the canonical Nextcloud uid on success, or false on failure.
		try {
			$uid = $this->idm->authenticate($loginName, $password);
			return $uid ?? false;
		} catch (\Throwable $e) {
			$this->logger->warning('CMCC IdM authenticate failed', [
				'app' => Application::APP_ID,
				'loginName' => $loginName,
				'exception' => $e,
			]);
			return false;
		}
	}

	#[\Override]
	public function userExists($uid): bool {
		return $this->idm->userExists($uid);
	}

	#[\Override]
	public function getUsers($search = '', $limit = null, $offset = null) {
		return $this->idm->searchUsers((string)$search, $limit, $offset);
	}

	#[\Override]
	public function getDisplayName($uid): string {
		return $this->idm->getDisplayName($uid) ?? (string)$uid;
	}

	#[\Override]
	public function getDisplayNames($search = '', $limit = null, $offset = null): array {
		$out = [];
		foreach ($this->getUsers($search, $limit, $offset) as $uid) {
			$out[$uid] = $this->getDisplayName($uid);
		}
		return $out;
	}

	#[\Override]
	public function deleteUser($uid): bool {
		// CMCC IdM owns the lifecycle. Nextcloud-side deletes are not propagated.
		return false;
	}

	#[\Override]
	public function hasUserListings(): bool {
		return true;
	}

	#[\Override]
	public function countUsers(): int|false {
		return $this->idm->countUsers() ?? false;
	}
}
