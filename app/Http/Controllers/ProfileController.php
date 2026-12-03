<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserAvatarStorage;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function updateAvatar(Request $request, UserAvatarStorage $storage): RedirectResponse
    {
        $data = $request->validate([
            'avatar' => [
                'bail', 'required', 'file', 'max:2048', 'image',
                'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp',
                'dimensions:min_width=96,min_height=96,max_width=4096,max_height=4096',
            ],
        ], [
            'avatar.required' => 'Selecione uma foto de perfil.',
            'avatar.file' => 'Selecione um arquivo de imagem.',
            'avatar.uploaded' => 'Envie uma foto de até 2 MB.',
            'avatar.max' => 'A foto deve ter até 2 MB.',
            'avatar.image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'avatar.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'avatar.extensions' => 'Use um arquivo com extensão JPG, JPEG, PNG ou WebP.',
            'avatar.dimensions' => 'A foto deve ter de 96 a 4096 pixels de largura e altura.',
        ]);

        $storage->save($request->user(), $data['avatar']);

        return to_route('profile.edit')->with('success', 'Foto de perfil atualizada.');
    }

    public function destroyAvatar(Request $request, UserAvatarStorage $storage): RedirectResponse
    {
        $storage->save($request->user(), null);

        return to_route('profile.edit')->with('success', 'Foto de perfil removida.');
    }

    public function avatar(User $user, UserAvatarStorage $storage): StreamedResponse
    {
        return $storage->response($user) ?? abort(404);
    }
}
