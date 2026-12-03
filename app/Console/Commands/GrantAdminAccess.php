<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantAdminAccess extends Command
{
    protected $signature = 'users:grant-admin {email}';

    protected $description = 'Grant billing report access to an existing user';

    /** Grant operator access without storing credentials in source code.
     *
     * @return int Command exit status.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('User not found. Register an account first.');

            return self::FAILURE;
        }

        $user->is_admin = true;
        $user->save();
        $this->info('Admin report access granted.');

        return self::SUCCESS;
    }
}
