<?php

declare(strict_types=1);

namespace Modules\Identity\Console;

use Illuminate\Console\Command;
use Modules\Identity\Application\InitialDevice;
use Modules\Identity\Domain\DeviceCredential;
use Throwable;

final class StageFirstDevice extends Command
{
    protected $signature = 'scz:stage-first-device';

    protected $description = 'Record the first local device as pending; never grant access';

    public function handle(InitialDevice $setup): int
    {
        $root = 'C:/sunchigoz-runtime/scz34-device-enrollment';
        if (! app()->environment('local') || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'sunchigoz_dev'
            || config('database.connections.mysql.username') !== 'scz_dev_app' || ! $this->input->isInteractive()
            || ! is_file($root.'/proof-passed') || ! is_file($root.'/client.pem') || ! is_file($root.'/device-ca.pem')) {
            $this->error('Verified local device preparation is required.');

            return self::FAILURE;
        }
        if (! $this->confirm('Stage the first device as PENDING on the initial branch (no login access)?')) {
            return self::FAILURE;
        }
        try {
            $credential = DeviceCredential::fromPem((string) file_get_contents($root.'/client.pem'), (string) file_get_contents($root.'/device-ca.pem'), time());
            $setup->stage((string) $this->ask('Company computer label'), $credential);
        } catch (Throwable) {
            $this->error('Device setup refused or failed. No sensitive details printed.');

            return self::FAILURE;
        }
        $this->info('First device and certificate staged as PENDING; no employee or management access enabled.');

        return self::SUCCESS;
    }
}
