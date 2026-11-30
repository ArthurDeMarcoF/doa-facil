<?php

namespace Database\Seeders;

use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        Cache::store('database')->lock('doafacil:demo-seeder', 60)->block(
            10,
            fn () => DB::transaction($this->seedDemo(...)),
        );
    }

    private function seedDemo(): void
    {
        $this->demoUser(UserRole::Admin, 'Administrador de demonstração');
        $representative = $this->demoUser(UserRole::Institution, 'Representante de demonstração');
        $donor = $this->demoUser(UserRole::Donor, 'Doador de demonstração');

        $institution = Institution::firstOrCreate(
            ['email' => 'contato@instituto-exemplo.test'],
            [
                'name' => 'Instituto Comunitário Exemplo',
                'description' => 'Instituição fictícia voltada à arrecadação de alimentos para famílias da comunidade.',
                'phone' => '(49) 0000-0000',
                'city' => 'Joaçaba',
                'state' => 'SC',
            ],
        );

        $institution->representatives()->syncWithoutDetaching([$representative->id]);

        $campaign = $institution->campaigns()->firstOrCreate(
            ['title' => 'Campanha de Alimentos da Comunidade'],
            [
                'description' => 'Arrecadação de alimentos não perecíveis para montar cestas básicas.',
                'needs' => 'Arroz, feijão e leite em pó.',
                'start_date' => today()->subWeek(),
                'end_date' => today()->addMonth(),
            ],
        );

        $donations = [
            ['description' => 'Arroz', 'quantity' => '5.000'],
            [
                'description' => 'Feijão',
                'quantity' => '2.500',
                'status' => DonationStatus::Received,
                'received_at' => now()->subDay(),
                'received_by' => $representative->id,
            ],
            ['description' => 'Leite em pó', 'quantity' => '1.250', 'status' => DonationStatus::Cancelled],
        ];

        foreach ($donations as $donation) {
            $campaign->donations()->firstOrCreate(
                ['user_id' => $donor->id, 'description' => $donation['description']],
                $donation + ['unit' => 'kg'],
            );
        }
    }

    private function demoUser(UserRole $role, string $name): User
    {
        $email = $role->value.'@doafacil.test';
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'DoaFacilDemo!2026', 'role' => $role],
        );

        if ($user->role !== $role) {
            throw new LogicException("O usuário de demonstração {$email} já existe com outro perfil.");
        }

        return $user;
    }
}
