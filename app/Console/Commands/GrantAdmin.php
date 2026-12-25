<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantAdmin extends Command
{
    protected $signature = 'app:grant-admin {email : Email address of the existing account}';

    protected $description = 'Promote an existing user account to administrator after confirmation';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user account was found for that email address.');

            return self::FAILURE;
        }

        $this->line("Name: {$user->name}");
        $this->line("Email: {$user->email}");
        $this->line("Current role: {$user->role}");

        if ($user->isAdmin()) {
            $this->info('This account is already an administrator. No changes were made.');

            return self::SUCCESS;
        }

        if (! $this->confirm("Promote {$user->email} to administrator?", false)) {
            $this->info('No changes were made.');

            return self::SUCCESS;
        }

        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->info('Administrator role granted successfully.');

        return self::SUCCESS;
    }
}
