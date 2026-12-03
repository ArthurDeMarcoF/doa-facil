<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class InstitutionRepresentativeController extends Controller
{
    public function store(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('manage-representatives');

        if ($request->has('user_id') || ! $request->hasAny(['name', 'email', 'password'])) {
            $data = $request->validate([
                'user_id' => ['required', 'integer', 'min:1'],
            ], [
                'user_id.required' => 'Selecione um representante para vincular.',
                'user_id.integer' => 'Selecione um representante válido.',
                'user_id.min' => 'Selecione um representante válido.',
            ]);

            DB::transaction(function () use ($institution, $data): void {
                $representative = User::query()->lockForUpdate()->find($data['user_id']);

                if ($representative?->role !== UserRole::Institution) {
                    throw ValidationException::withMessages(['user_id' => 'Selecione um usuário com perfil de representante.']);
                }

                $institution->representatives()->syncWithoutDetaching([$representative->id]);
            }, attempts: 3);

            return to_route('institutions.edit', $institution)
                ->with('success', 'Representante vinculado à instituição com sucesso.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Use uma senha de até 72 bytes, sem caracteres nulos.');
                    }
                },
            ],
        ], [
            'name.required' => 'Informe o nome do representante.',
            'name.string' => 'Informe um nome válido para o representante.',
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'email.required' => 'Informe o e-mail do representante.',
            'email.email' => 'Informe um e-mail válido.',
            'email.string' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.required' => 'Informe a senha inicial do representante.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'A senha precisa ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha precisa ser igual à senha.',
        ]);

        try {
            DB::transaction(function () use ($data, $institution): void {
                $representative = new User([
                    'name' => trim($data['name']),
                    'email' => trim($data['email']),
                    'password' => Hash::make($data['password']),
                ]);
                $representative->role = UserRole::Institution;
                $representative->active = true;
                $representative->save();

                $institution->representatives()->syncWithoutDetaching([$representative->id]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'Já existe um usuário cadastrado com este e-mail.',
            ]);
        }

        return to_route('institutions.edit', $institution)
            ->with('success', 'Representante cadastrado e vinculado à instituição com sucesso.');
    }

    public function destroy(Institution $institution, User $user): RedirectResponse
    {
        Gate::authorize('manage-representatives');

        DB::transaction(function () use ($institution, $user): void {
            $representative = User::query()->lockForUpdate()->findOrFail($user->id);
            $institution->representatives()->detach($representative->id);
        }, attempts: 3);

        return to_route('institutions.edit', $institution)
            ->with('success', 'Vínculo do representante removido com sucesso.');
    }
}
