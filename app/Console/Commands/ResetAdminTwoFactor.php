<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

/** Recovery procedure when an administrator loses access to their authenticator device. */
class ResetAdminTwoFactor extends Command
{
    protected $signature = 'app:reset-admin-2fa {username}';

    protected $description = 'Remove two-factor authentication from a Super Admin account (server access required)';

    public function handle(AuditLogger $audit): int
    {
        $user = User::where('role', User::ROLE_ADMIN)->where('username', strtolower($this->argument('username')))->first();
        if (! $user) {
            $this->error('No Super Admin with that username.');

            return self::FAILURE;
        }
        if (! $this->confirm("Remove two-factor authentication from {$user->username}?")) {
            return self::SUCCESS;
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $audit->log('2fa_reset_cli', 'auth', $user->id);
        $this->info('Two-factor authentication removed. The admin will be asked to set it up again at next login.');

        return self::SUCCESS;
    }
}
