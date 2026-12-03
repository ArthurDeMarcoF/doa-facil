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
        $this->demoUser(UserRole::Admin, 'Admin', ['Administrador de demonstração', 'Helena Ribeiro']);
        $representative = $this->demoUser(UserRole::Institution, 'Instituição', ['Representante de demonstração', 'Mariana Duarte']);
        $donor = $this->demoUser(UserRole::Donor, 'Doador', ['Doador de demonstração', 'Rafael Nunes']);

        $institution = $this->demoInstitution();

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

    private function demoInstitution(): Institution
    {
        $email = 'contato@caminhosdovale.test';
        $name = 'Associação Comunitária Caminhos do Vale';
        $description = 'A associação organiza a arrecadação de alimentos e distribui cestas básicas a famílias de Joaçaba.';
        $phone = '(49) 3000-0142';

        $legacy = Institution::query()->where('email', 'contato@instituto-exemplo.test')->oldest('id')->first();

        if ($legacy === null) {
            return Institution::firstOrCreate(['email' => $email], [
                'name' => $name,
                'description' => $description,
                'phone' => $phone,
                'city' => 'Joaçaba',
                'state' => 'SC',
            ]);
        }

        if (! Institution::query()->where('email', $email)->exists()) {
            $legacy->email = $email;
        }

        if ($legacy->name === 'Instituto Comunitário Exemplo') {
            $legacy->name = $name;
        }

        if ($legacy->description === 'Instituição fictícia voltada à arrecadação de alimentos para famílias da comunidade.') {
            $legacy->description = $description;
        }

        if ($legacy->phone === '(49) 0000-0000') {
            $legacy->phone = $phone;
        }

        $legacy->save();

        return $legacy;
    }

    private function demoUser(UserRole $role, string $name, array $legacyNames): User
    {
        $email = $role->value.'@doafacil.test';
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'DoaFacilDemo!2026', 'role' => $role],
        );

        if ($user->role !== $role) {
            throw new LogicException("O usuário de demonstração {$email} já existe com outro perfil.");
        }

        if (in_array($user->name, $legacyNames, true)) {
            $user->update(['name' => $name]);
        }

        return $user;
    }
}
