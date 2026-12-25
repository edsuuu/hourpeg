<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Cria um administrador da instalação';

    public function handle(): int
    {
        $data = [
            'name' => trim((string) $this->ask('Nome')),
            'email' => mb_strtolower(trim((string) $this->ask('E-mail'))),
            'password' => (string) $this->secret('Senha (8 caracteres ou mais)'),
            'password_confirmation' => (string) $this->secret('Repita a senha'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'max:40'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ], attributes: ['name' => 'nome', 'email' => 'e-mail', 'password' => 'senha']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data): void {
            $admin = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'email_verified_at' => now(),
            ]);
            $admin->assignRole(User::ROLE_ADMIN);
        });

        $this->info('Administrador criado. Entre em '.route('login'));

        return self::SUCCESS;
    }
}
