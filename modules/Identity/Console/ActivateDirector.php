<?php

declare(strict_types=1);

namespace Modules\Identity\Console;

use Illuminate\Console\Command;
use Modules\Identity\Application\InitialActivation;
use Modules\Identity\Domain\DeviceCredential;
use Modules\Identity\Domain\StaffUsername;
use Modules\Identity\Domain\Totp;
use Throwable;

final class ActivateDirector extends Command
{
    protected $signature = 'scz:activate-initial-director';

    protected $description = 'One-time local Director activation after verified management transport and offline CA custody';

    public function handle(InitialActivation $activation): int
    {
        $root = 'C:/sunchigoz-runtime/scz34-device-enrollment';
        $configPath = 'C:/sunchigoz-runtime/scz02ef/apache.conf';
        $proofPath = 'C:/sunchigoz-runtime/scz34-management-transport/verified.sha256';
        if (! app()->environment('local') || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'sunchigoz_dev'
            || config('database.connections.mysql.username') !== 'scz_dev_app' || ! $this->input->isInteractive()
            || ! is_file($proofPath) || ! is_file($configPath) || ! is_file($root.'/client.pem') || ! is_file($root.'/device-ca.pem')
            || is_file($root.'/device-ca.key.enc') || is_file($root.'/device-ca.key') || is_file($root.'/hf02-trust-owned')) {
            $this->error('Verified local transport and offline CA custody required.');

            return self::FAILURE;
        }
        $proof = file_get_contents($proofPath);
        $hash = hash_file('sha256', $configPath);
        if (! is_string($proof) || ! is_string($hash) || ! hash_equals(trim($proof), $hash)) {
            $this->error('Management transport config no longer matches verified evidence.');

            return self::FAILURE;
        }
        if (! $this->confirm('Verified offline encrypted CA backup and separate passphrase custody; activate only the first Director and device?')) {
            return self::FAILURE;
        }
        try {
            $username = StaffUsername::normalize((string) $this->ask('Director username'));
            $password = (string) $this->secret('New password (14–72 bytes)');
            $confirm = (string) $this->secret('Confirm password');
            if ($username === null || strlen($password) < 14 || strlen($password) > 72 || str_contains($password, "\0") || ! hash_equals($password, $confirm)) {
                $this->error('Invalid username or password confirmation.');

                return self::FAILURE;
            }
            $credential = DeviceCredential::fromPem((string) file_get_contents($root.'/client.pem'), (string) file_get_contents($root.'/device-ca.pem'), time());
            $secret = random_bytes(20);
            $this->line('In your authenticator app choose manual setup: SunChigoz / '.$username.'; time-based SHA1, six digits, 30 seconds.');
            $this->line('Setup key (private, never share or capture): '.Totp::base32($secret));
            $code = (string) $this->secret('Current six-digit authenticator code');
            if (! $activation->activate($credential, $username, $password, $secret, $code, time())) {
                $this->error('Activation refused. No bootstrap changes committed. Delete the unused authenticator entry before a reviewed retry.');

                return self::FAILURE;
            }
        } catch (Throwable) {
            $this->error('Activation failed; do not share secret or raw diagnostics. Inspect state before retry.');

            return self::FAILURE;
        }
        $this->info('Initial Director and device activated. Use a fresh subsequent authenticator code for browser sign-in.');

        return self::SUCCESS;
    }
}
