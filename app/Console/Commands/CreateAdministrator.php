<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdministrator extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Cria uma conta administrativa com senha informada em um terminal interativo';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Execute o comando em um terminal interativo.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nome'));
        $email = Str::lower(trim((string) $this->ask('E-mail')));
        $password = (string) $this->secret('Senha (mínimo de 20 caracteres)', false);
        $confirmation = $this->secret('Confirme a senha', false);

        if (strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('A senha deve ter até 72 bytes e não pode conter caracteres nulos.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(20)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        try {
            $user = new User($validator->validated());
            $user->role = UserRole::Admin;
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('Já existe uma conta com esse e-mail.');

            return self::FAILURE;
        }

        $this->info('Administrador criado com sucesso.');

        return self::SUCCESS;
    }
}
