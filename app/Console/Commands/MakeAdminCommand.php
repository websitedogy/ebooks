<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MakeAdminCommand extends Command
{
    protected $signature = 'rasa:make-admin {username : Unique username for the administrator} {--name= : Display name} {--generate-password : Generate and display a one-time secure password}';

    protected $description = 'Create or promote an administrator account using the command line';

    public function handle(): int
    {
        $generatePassword = (bool) $this->option('generate-password');
        if (! $this->input->isInteractive() && ! $generatePassword) {
            $this->error('Run this command interactively or use --generate-password to create a one-time password.');

            return self::FAILURE;
        }

        $username = trim((string) $this->argument('username'));
        $user = User::where('username', $username)->first();
        $uniqueUsername = Rule::unique('users', 'username');
        if ($user) {
            $uniqueUsername->ignore($user->id);
        }
        $validator = Validator::make(
            ['username' => $username],
            ['username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:50', $uniqueUsername]],
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first('username'));

            return self::FAILURE;
        }

        $name = $user?->name ?? $this->option('name');
        if (! $name) {
            $name = $this->input->isInteractive() ? $this->ask('Administrator name', $username) : $username;
        }

        $password = $generatePassword ? Str::password(24, true, true, true) : $this->secret('Password (minimum 12 characters, mixed case and numbers)');
        $confirmation = $generatePassword ? $password : $this->secret('Confirm password');
        $passwordValidator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()]],
        );
        if ($passwordValidator->fails()) {
            $this->error($passwordValidator->errors()->first('password'));

            return self::FAILURE;
        }

        $user ??= new User(['name' => $name, 'username' => $username]);
        $user->forceFill([
            'name' => $name,
            'username' => $username,
            'password' => Hash::make($password),
            'is_admin' => true,
        ])->save();

        $this->info("Administrator account ready for {$username}.");
        if ($generatePassword) {
            $this->line('Generated password (save it now): '.$password);
        }

        return self::SUCCESS;
    }
}
