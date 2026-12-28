<?php

namespace App\Console\Commands;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--name=} {--email=}';

    protected $description = 'Maak een gebruiker die producties mag aanmaken';

    public function handle(CreateNewUser $createNewUser): int
    {
        $email = Str::lower((string) ($this->option('email') ?? $this->ask(__('console.email'))));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $password = (string) $this->secret(__('console.password'));

            try {
                $user = $createNewUser->create([
                    'name' => (string) ($this->option('name') ?? $this->ask(__('console.name'))),
                    'email' => $email,
                    'password' => $password,
                    'password_confirmation' => $password,
                ]);
            } catch (ValidationException $exception) {
                foreach ($exception->validator->errors()->all() as $message) {
                    $this->error($message);
                }

                return self::FAILURE;
            }
        }

        $user->forceFill(['can_create_productions' => true])->save();
        $this->info(__('console.admin_ready', ['email' => $email]));

        return self::SUCCESS;
    }
}
