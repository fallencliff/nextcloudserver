<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Controller;

use OCA\CmccCore\AppInfo\Application;
use OCA\CmccCore\Service\SyncService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * Push-style provisioning API consumed by the upstream HR / IdM system.
 *
 * The endpoints are intentionally declared #[PublicPage] so they don't require
 * a Nextcloud session. They MUST be protected by a shared-secret header that
 * the upstream system signs. The {@see authenticate()} helper enforces this.
 *
 * Configure the shared secret with:
 *   ./occ config:app:set cmcc_core webhook_secret --value=<long-random-string>
 *
 * Replace the shared-secret check with mTLS / signed JWT / SPIFFE before prod.
 */
class SyncController extends Controller {

	private const AUTH_HEADER = 'X-Cmcc-Token';

	public function __construct(
		IRequest $request,
		private readonly SyncService $sync,
		private readonly \OCP\IConfig $config,
		private readonly LoggerInterface $logger,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoCSRFRequired]
	#[PublicPage]
	public function status(): JSONResponse {
		return new JSONResponse([
			'app' => Application::APP_ID,
			'ok' => true,
		]);
	}

	#[NoCSRFRequired]
	#[PublicPage]
	#[BruteForceProtection(action: 'cmcc_core_sync')]
	public function upsertUser(): JSONResponse {
		if (!$this->authenticate()) {
			return $this->unauthorized();
		}
		$payload = $this->payload();
		$this->sync->upsertUser($payload);
		return new JSONResponse(['ok' => true]);
	}

	#[NoCSRFRequired]
	#[PublicPage]
	#[BruteForceProtection(action: 'cmcc_core_sync')]
	public function disableUser(string $uid): JSONResponse {
		if (!$this->authenticate()) {
			return $this->unauthorized();
		}
		$this->sync->disableUser($uid);
		return new JSONResponse(['ok' => true]);
	}

	#[NoCSRFRequired]
	#[PublicPage]
	#[BruteForceProtection(action: 'cmcc_core_sync')]
	public function deleteUser(string $uid): JSONResponse {
		if (!$this->authenticate()) {
			return $this->unauthorized();
		}
		$this->sync->deleteUser($uid);
		return new JSONResponse(['ok' => true]);
	}

	#[NoCSRFRequired]
	#[PublicPage]
	#[BruteForceProtection(action: 'cmcc_core_sync')]
	public function upsertOrgUnit(): JSONResponse {
		if (!$this->authenticate()) {
			return $this->unauthorized();
		}
		$payload = $this->payload();
		$this->sync->upsertOrgUnit($payload);
		return new JSONResponse(['ok' => true]);
	}

	#[NoCSRFRequired]
	#[PublicPage]
	#[BruteForceProtection(action: 'cmcc_core_sync')]
	public function reconcile(): JSONResponse {
		if (!$this->authenticate()) {
			return $this->unauthorized();
		}
		$counters = $this->sync->reconcileAll();
		return new JSONResponse(['ok' => true, 'counters' => $counters]);
	}

	// ------------------------------------------------------------------

	private function authenticate(): bool {
		$expected = $this->config->getAppValue(Application::APP_ID, 'webhook_secret', '');
		if ($expected === '') {
			$this->logger->error('cmcc_core webhook_secret is not configured; rejecting request', [
				'app' => Application::APP_ID,
			]);
			return false;
		}
		$got = (string)$this->request->getHeader(self::AUTH_HEADER);
		return hash_equals($expected, $got);
	}

	private function unauthorized(): JSONResponse {
		$response = new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		$response->throttle();
		return $response;
	}

	/** @return array<string,mixed> */
	private function payload(): array {
		$raw = (string)file_get_contents('php://input');
		if ($raw === '') {
			return [];
		}
		try {
			$decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
		} catch (\JsonException) {
			return [];
		}
		return is_array($decoded) ? $decoded : [];
	}
}
