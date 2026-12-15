<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class Setup extends Command
{
    protected $signature = 'lemongrass:setup';

    protected $description = 'Prepare the database on a server: update the tables, and add the starting data only when there are no users yet';

    public function handle(): int
    {
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (User::exists()) {
            $this->info('Existing data found. Nothing was changed.');

            return self::SUCCESS;
        }

        $password = (string) config('lemongrass.seed_password');

        if (app()->isProduction() && ($password === 'password' || strlen($password) < 8)) {
            $this->error('Set SEED_PASSWORD to a private password of at least 8 characters, then deploy again.');

            return self::FAILURE;
        }

        return $this->call('db:seed', ['--force' => true]);
    }
}
