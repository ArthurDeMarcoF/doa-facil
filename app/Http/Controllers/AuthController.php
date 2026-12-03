<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.string' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'password.required' => 'Informe sua senha.',
            'password.string' => 'Informe uma senha válida.',
        ]);

        if (strlen($credentials['password']) > 72 || str_contains($credentials['password'], "\0")
            || ! Auth::attempt($credentials + ['active' => true])) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }

        return $this->afterAuthentication($request);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Use uma senha de até 72 bytes, sem caracteres nulos.');
                    }
                },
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
            'password.required' => 'Informe sua senha.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'A senha precisa ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha precisa ser igual à senha.',
            'role.missing' => 'O cadastro público é exclusivo para doadores.',
            'active.missing' => 'O estado da conta é definido pelo sistema.',
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $user->role = UserRole::Donor;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este e-mail.']);
        }

        Auth::login($user);

        return $this->afterAuthentication($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    private function afterAuthentication(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $campaignId = $request->session()->pull('donation.campaign_id');

        if ($campaignId === null) {
            return to_route('dashboard');
        }

        if (Campaign::query()->publiclyVisible()->whereKey($campaignId)->exists()) {
            return to_route('campaigns.show', $campaignId);
        }

        return to_route('campaigns.index')->with('error', 'Esta campanha não está disponível para novas doações.');
    }
}
