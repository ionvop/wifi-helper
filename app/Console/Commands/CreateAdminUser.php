<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:create {--name= : Administrator display name} {--email= : Administrator email address} {--username= : Administrator login username} {--password= : Administrator password}')]
#[Description('Create an active administrator account')]
class CreateAdminUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->resolveOption('name', 'Name');
        $email = $this->resolveOption('email', 'Email address');
        $username = $this->resolveOption('username', 'Username');
        $password = $this->resolveOption('password', 'Password', secret: true);

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => $password,
            'role' => UserRole::Admin,
            'status' => AccountStatus::Active,
        ]);

        $this->info("Administrator {$user->username} created.");

        return self::SUCCESS;
    }

    /**
     * Resolve an option value, prompting when it was not supplied.
     */
    private function resolveOption(string $option, string $prompt, bool $secret = false): string
    {
        $value = $this->option($option);

        if (is_string($value) && ($secret ? $value !== '' : trim($value) !== '')) {
            return $secret ? $value : trim($value);
        }

        $answer = $secret ? $this->secret($prompt) : $this->ask($prompt);

        if (! is_string($answer)) {
            return '';
        }

        return $secret ? $answer : trim($answer);
    }
}
