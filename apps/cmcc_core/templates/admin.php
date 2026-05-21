<?php
/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * @var array $_
 * @var \OCP\IL10N $l
 */
?>
<div class="section" id="cmcc_core">
	<h2><?php p($l->t('CMCC integration')); ?></h2>

	<p class="settings-hint">
		<?php p($l->t('This is the scaffold settings page for the CMCC Core Integration app. Configure the real values via occ until the UI is implemented.')); ?>
	</p>

	<dl>
		<dt><?php p($l->t('Backend enabled')); ?></dt>
		<dd><code><?php p($_['backend_enabled']); ?></code></dd>

		<dt><?php p($l->t('IdM base URL')); ?></dt>
		<dd><code><?php p($_['base_url'] === '' ? '(not set)' : $_['base_url']); ?></code></dd>

		<dt><?php p($l->t('Webhook shared secret')); ?></dt>
		<dd><code><?php p($_['webhook_secret_set'] ? '(set)' : '(not set)'); ?></code></dd>
	</dl>

	<h3><?php p($l->t('Quick start')); ?></h3>
	<pre><code>occ config:app:set cmcc_core base_url      --value=https://idm.cmcc.internal
occ config:app:set cmcc_core auth_token    --value=&lt;token&gt;
occ config:app:set cmcc_core webhook_secret --value=&lt;long-random-string&gt;
occ config:app:set cmcc_core backend_enabled --value=yes
occ cmcc:sync --dry-run</code></pre>
</div>
