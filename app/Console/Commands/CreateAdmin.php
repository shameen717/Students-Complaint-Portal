<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'portal:admin {--if-missing : Do nothing when an admin already exists}';

    protected $description = 'Create an admin login, or set a new password for an existing one';

    public function handle(): int
    {
        if ($this->option('if-missing') && User::where('role', 'admin')->exists()) {
            return self::SUCCESS;
        }

        $this->info('Create the admin login for the portal.');

        for ($try = 0; $try < 5; $try++) {
            $data = [
                'email' => strtolower(trim((string) $this->ask('Admin email'))),
                'password' => (string) $this->ask('Admin password (at least 8 characters)'),
            ];
            $validator = Validator::make($data, [
                'email' => 'required|email|max:255',
                'password' => 'required|string|min:8',
            ]);

            if ($validator->passes()) {
                User::updateOrCreate(['email' => $data['email']], [
                    'name' => 'Admin',
                    'password' => $data['password'],
                    'role' => 'admin',
                ]);
                $this->info('Admin login saved for '.$data['email']);

                return self::SUCCESS;
            }

            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
        }

        return self::FAILURE;
    }
}
