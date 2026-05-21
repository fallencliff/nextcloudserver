<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Service;

use OCA\CmccCore\AppInfo\Application;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use Psr\Log\LoggerInterface;

/**
 * Adapter to the CMCC unified identity center (IdM).
 *
 * The exact wire protocol is unknown at scaffold time. Every public method
 * returns a safe-empty value and logs a TODO, so the surrounding code (User
 * backend, Group backend, Sync controller, occ command) can already be wired
 * end-to-end and unit tested with mocks.
 *
 * Configuration (set with `occ config:app:set cmcc_core <key> --value=<v>`):
 *   - base_url       Base URL of the IdM REST API, e.g. https://idm.cmcc.internal
 *   - auth_token     Static bearer token (replace with mTLS / signed JWT for prod)
 *   - timeout        Per-request timeout in seconds (default 5)
 *
 * When the real API document arrives, change *only* this class. The rest of the
 * app already speaks in the language defined by these methods.
 */
class IdmClient {

	public function __construct(
		private readonly IClientService $httpFactory,
		private readonly IConfig $config,
		private readonly LoggerInterface $logger,
	) {
	}

	// region authentication ------------------------------------------------

	/**
	 * Verify credentials against the IdM.
	 *
	 * @return string|null Canonical uid on success, null on failure.
	 */
	public function authenticate(string $loginName, string $password): ?string {
		$this->todo(__METHOD__, ['loginName' => $loginName]);
		return null;
	}

	// endregion

	// region user lookups --------------------------------------------------

	public function userExists(string $uid): bool {
		$this->todo(__METHOD__, ['uid' => $uid]);
		return false;
	}

	/**
	 * @return list<string> List of uids matching $search.
	 */
	public function searchUsers(string $search, ?int $limit, ?int $offset): array {
		$this->todo(__METHOD__, compact('search', 'limit', 'offset'));
		return [];
	}

	public function getDisplayName(string $uid): ?string {
		$this->todo(__METHOD__, ['uid' => $uid]);
		return null;
	}

	public function countUsers(): ?int {
		$this->todo(__METHOD__);
		return null;
	}

	// endregion

	// region group / org lookups ------------------------------------------

	public function isUserInGroup(string $uid, string $gid): bool {
		$this->todo(__METHOD__, compact('uid', 'gid'));
		return false;
	}

	/** @return list<string> */
	public function getUserGroups(string $uid): array {
		$this->todo(__METHOD__, ['uid' => $uid]);
		return [];
	}

	/** @return list<string> */
	public function searchGroups(string $search, int $limit, int $offset): array {
		$this->todo(__METHOD__, compact('search', 'limit', 'offset'));
		return [];
	}

	public function groupExists(string $gid): bool {
		$this->todo(__METHOD__, ['gid' => $gid]);
		return false;
	}

	/** @return list<string> List of uids. */
	public function usersInGroup(string $gid, string $search, int $limit, int $offset): array {
		$this->todo(__METHOD__, compact('gid', 'search', 'limit', 'offset'));
		return [];
	}

	public function getGroupDisplayName(string $gid): ?string {
		$this->todo(__METHOD__, ['gid' => $gid]);
		return null;
	}

	// endregion

	// region reconciliation -----------------------------------------------

	/**
	 * Pull all users / org-units from the upstream IdM. Implementations are
	 * expected to yield batches to bound memory usage.
	 *
	 * @return iterable<array{type:'user'|'org', payload:array<string,mixed>}>
	 */
	public function listAll(): iterable {
		$this->todo(__METHOD__);
		return [];
	}

	// endregion

	// region helpers ------------------------------------------------------

	private function todo(string $method, array $context = []): void {
		$this->logger->info('IdmClient is a scaffold: ' . $method . ' is not implemented yet', [
			'app' => Application::APP_ID,
			'context' => $context,
		]);
	}

	/**
	 * Convenience for the eventual real implementation.
	 */
	protected function http(): \OCP\Http\Client\IClient {
		return $this->httpFactory->newClient();
	}

	protected function cfg(string $key, string $default = ''): string {
		return $this->config->getAppValue(Application::APP_ID, $key, $default);
	}

	// endregion
}
