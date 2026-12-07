<?php

declare(strict_types=1);

namespace Modules\Identity\Console;

use Illuminate\Console\Command;
use Modules\Identity\Application\InitialDirector;
use Throwable;

final class StageDirector extends Command
{
    protected $signature = 'scz:stage-director';

    protected $description = 'Stage the initial organization and inactive Director; does not enable login';

    public function handle(InitialDirector $setup): int
    {
        if (! app()->environment('local') || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'sunchigoz_dev'
            || config('database.connections.mysql.username') !== 'scz_dev_app' || ! $this->input->isInteractive()) {
            $this->error('Only interactive local development with the dedicated runtime account is allowed.');

            return self::FAILURE;
        }
        if (! $this->confirm('Create the initial local organization and a PENDING Director (no login or password)?')) {
            return self::FAILURE;
        }
        try {
            $setup->stage((string) $this->ask('Director name'), (string) $this->ask('Director contact email (optional; not a login)'),
                (string) $this->ask('Main branch name'), (string) $this->ask('Default warehouse name'));
        } catch (Throwable) {
            $this->error('Setup refused or failed. No sensitive details printed; inspect state before retry.');

            return self::FAILURE;
        }
        $this->info('Initial branch, warehouse and pending Director staged. No management access enabled.');

        return self::SUCCESS;
    }
}
