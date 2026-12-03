<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'bail', 'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['missing'],
            'active' => ['missing'],
        ], [
            'name.required' => 'Informe seu nome.',
            'name.string' => 'Informe um nome válido.',
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.string' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'email.unique' => 'Já existe uma conta com este e-mail.',
            'role.missing' => 'O perfil de acesso não pode ser alterado por aqui.',
            'active.missing' => 'O estado da conta é definido pelo sistema.',
        ]);

        $user->fill($data);

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este e-mail.']);
        }

        return to_route('profile.edit')->with('success', 'Dados do perfil atualizados.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Use uma senha de até 72 bytes, sem caracteres nulos.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Informe sua senha atual.',
            'current_password.string' => 'Informe uma senha atual válida.',
            'current_password.current_password' => 'A senha atual está incorreta.',
            'password.required' => 'Informe a nova senha.',
            'password.string' => 'Informe uma nova senha válida.',
            'password.min' => 'A nova senha precisa ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação precisa ser igual à nova senha.',
        ]);

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->save();

        $request->session()->regenerate();

        return to_route('profile.edit')->with('success', 'Senha alterada com sucesso.');
    }
}
