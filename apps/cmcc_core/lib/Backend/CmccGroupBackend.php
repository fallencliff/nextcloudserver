<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Backend;

use OCA\CmccCore\Service\IdmClient;
use OCP\Group\Backend\ABackend;
use OCP\Group\Backend\IGroupDetailsBackend;

/**
 * Scaffold group backend exposing the CMCC organization tree as flat Nextcloud
 * groups. The organization hierarchy is encoded in the group id (e.g.
 * "ou:hq.platform.dev") and surfaced in the display name returned by
 * {@see getGroupDetails()}.
 *
 * If a deeper hierarchy is required in the UI later, complement this backend with
 * the Groupfolders / Circles apps or with a custom org-tree REST endpoint.
 */
class CmccGroupBackend extends ABackend implements IGroupDetailsBackend {

	public function __construct(
		private readonly IdmClient $idm,
	) {
	}

	#[\Override]
	public function inGroup($uid, $gid): bool {
		return $this->idm->isUserInGroup((string)$uid, (string)$gid);
	}

	#[\Override]
	public function getUserGroups($uid): array {
		return $this->idm->getUserGroups((string)$uid);
	}

	#[\Override]
	public function getGroups(string $search = '', int $limit = -1, int $offset = 0): array {
		return $this->idm->searchGroups($search, $limit, $offset);
	}

	#[\Override]
	public function groupExists($gid): bool {
		return $this->idm->groupExists((string)$gid);
	}

	#[\Override]
	public function usersInGroup($gid, $search = '', $limit = -1, $offset = 0): array {
		return $this->idm->usersInGroup((string)$gid, (string)$search, $limit, $offset);
	}

	#[\Override]
	public function getGroupDetails(string $gid): array {
		$displayName = $this->idm->getGroupDisplayName($gid) ?? $gid;
		return [
			'gid' => $gid,
			'displayName' => $displayName,
		];
	}
}
