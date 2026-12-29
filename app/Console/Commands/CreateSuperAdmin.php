<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Interactive creation of a Super Admin. No default administrator password exists anywhere in the code.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin';

    protected $description = 'Securely create a Super Admin account (interactive)';

    public function handle(): int
    {
        $this->info('Create a MAX HEALTH CARE Super Admin account');

        $name = text('Full name', required: true, validate: fn ($v) => mb_strlen($v) > 255 ? 'Too long.' : null);
        $username = strtolower(text('Username', required: true, validate: function ($v) {
            $v = strtolower(trim($v));
            if (! preg_match('/^[a-z0-9._\-]{4,60}$/', $v)) {
                return 'Use 4-60 lowercase letters, numbers, dots, dashes or underscores.';
            }

            return User::withTrashed()->where('username', $v)->exists() ? 'This username is already taken.' : null;
        }));
        $email = text('E-mail address (optional)', validate: fn ($v) => $v !== '' && ! filter_var($v, FILTER_VALIDATE_EMAIL) ? 'Invalid e-mail address.' : null);

        $pass = password('Password (min 8 chars, upper & lower case, number, symbol)', required: true, validate: function ($v) {
            $validator = Validator::make(['password' => $v], ['password' => [Password::defaults()]]);

            return $validator->fails() ? $validator->errors()->first('password') : null;
        });
        $confirm = password('Confirm password', required: true);
        if (! hash_equals($pass, $confirm)) {
            $this->error('Passwords do not match. Nothing was created.');

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'username' => trim($username), 'email' => $email ?: null]);
        $user->forceFill([
            'password' => Hash::make($pass),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $this->info("Super Admin \"{$user->username}\" created.");
        $this->line('Sign in at '.route('admin.login').' — you will be asked to set up two-factor authentication with an authenticator app.');

        return self::SUCCESS;
    }
}
