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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InstitutionRepresentativeController extends Controller
{
    public function store(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('manage-representatives');

        if ($request->filled('user_id') || ! $request->filled('email')) {
            $data = $request->validate([
                'user_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')->where('role', UserRole::Institution->value),
                ],
            ], [
                'user_id.required' => 'Selecione um representante para vincular.',
                'user_id.exists' => 'O usuário selecionado não possui perfil de representante de instituição.',
            ]);

            $institution->representatives()->syncWithoutDetaching([(int) $data['user_id']]);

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
            'email.required' => 'Informe o e-mail do representante.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.required' => 'Informe a senha inicial do representante.',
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

        $institution->representatives()->detach($user->id);

        return to_route('institutions.edit', $institution)
            ->with('success', 'Vínculo do representante removido com sucesso.');
    }
}
