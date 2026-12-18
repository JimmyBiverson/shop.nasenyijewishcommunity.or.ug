<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('store:admin {email}')]
#[Description('Create or promote an administrator for the Nasenyi store')]
class CreateStoreAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $name = $this->ask('Administrator name');
            $password = $this->secret('Password');

            if ($name === null || trim($name) === '' || $password === null || strlen($password) < 12) {
                $this->error('Provide a name and a password of at least 12 characters.');

                return self::FAILURE;
            }

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info("Store administrator access enabled for {$user->email}.");

        return self::SUCCESS;
    }
}
