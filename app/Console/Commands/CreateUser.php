<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateUser extends Command
{
    protected $signature = 'user:create {name} {email} {--admin : Give the account administrator rights}';

    protected $description = 'Create a user account (public registration is disabled)';

    public function handle(): int
    {
        $input = [
            'name' => $this->argument('name'),
            'email' => mb_strtolower($this->argument('email')),
            // Prompted, never an argument, so it stays out of shell history.
            'password' => $this->secret('Password'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->role = $this->option('admin') ? UserRole::Admin : UserRole::Staff;
        $user->save();

        $this->info("{$user->role->label()} account created for {$user->email}.");

        return self::SUCCESS;
    }
}
