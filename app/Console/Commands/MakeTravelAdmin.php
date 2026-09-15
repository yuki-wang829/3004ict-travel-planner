<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeTravelAdmin extends Command
{
    protected $signature = 'travel:make-admin {email : Email of an existing local account}';

    protected $description = 'Give an existing local account access to destination and tag management';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('This setup command is only available in the local environment.');

            return self::FAILURE;
        }
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Register the account first.');

            return self::FAILURE;
        }
        $user->role = 'admin';
        $user->save();
        $this->info('Administrator access enabled for '.$user->email);

        return self::SUCCESS;
    }
}
