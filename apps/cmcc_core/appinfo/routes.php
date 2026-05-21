<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
return [
	'routes' => [
		// Health check.
		[
			'name' => 'sync#status',
			'url' => '/api/v1/status',
			'verb' => 'GET',
		],

		// Push-style provisioning endpoints called by the upstream IdM / HR system.
		// Replace authentication with a real signed token / mTLS check before production use.
		[
			'name' => 'sync#upsertUser',
			'url' => '/api/v1/users',
			'verb' => 'POST',
		],
		[
			'name' => 'sync#disableUser',
			'url' => '/api/v1/users/{uid}/disable',
			'verb' => 'POST',
		],
		[
			'name' => 'sync#deleteUser',
			'url' => '/api/v1/users/{uid}',
			'verb' => 'DELETE',
		],
		[
			'name' => 'sync#upsertOrgUnit',
			'url' => '/api/v1/org-units',
			'verb' => 'POST',
		],

		// Trigger a full reconcile (pull from upstream). Useful for kicking the
		// background sync manually from an authenticated admin tool.
		[
			'name' => 'sync#reconcile',
			'url' => '/api/v1/reconcile',
			'verb' => 'POST',
		],
	],
];
