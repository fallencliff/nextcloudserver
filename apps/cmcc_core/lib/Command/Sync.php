<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 CMCC
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CmccCore\Command;

use OC\Core\Command\Base;
use OCA\CmccCore\Service\SyncService;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `./occ cmcc:sync` -- reconcile Nextcloud with the upstream CMCC IdM.
 *
 * Run modes:
 *   --dry-run   Walk the upstream tree but do not write to Nextcloud.
 *   (default)   Apply upserts.
 */
class Sync extends Base {

	public function __construct(
		private readonly SyncService $sync,
	) {
		parent::__construct();
	}

	#[\Override]
	protected function configure(): void {
		parent::configure();
		$this
			->setName('cmcc:sync')
			->setDescription('Reconcile Nextcloud users and groups with the CMCC unified identity center.')
			->addOption('dry-run', null, InputOption::VALUE_NONE, 'Do not write any changes.');
	}

	#[\Override]
	protected function execute(InputInterface $input, OutputInterface $output): int {
		if ($input->getOption('dry-run')) {
			$output->writeln('<comment>dry-run mode is a TODO; nothing happens yet.</comment>');
			return 0;
		}
		$counters = $this->sync->reconcileAll();
		$output->writeln(sprintf('<info>users:</info> %d  <info>org-units:</info> %d',
			$counters['user'] ?? 0,
			$counters['org'] ?? 0,
		));
		return 0;
	}
}
