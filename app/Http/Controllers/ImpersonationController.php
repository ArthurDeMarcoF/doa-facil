<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ImpersonationController extends Controller
{
    public const SESSION_KEY = 'impersonator_id';

    public function start(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $admin = $request->user();

        if ($request->session()->has(self::SESSION_KEY)) {
            return back()->with('error', 'Encerre o acesso atual antes de entrar em outra conta.');
        }

        if ($user->is($admin) || $user->role === UserRole::Admin) {
            return back()->with('error', 'Não é possível entrar na conta de um administrador.');
        }

        if (! $user->active) {
            return back()->with('error', 'Ative a conta antes de acessá-la.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $admin->id);

        return to_route('dashboard')->with('success', "Você está acessando a conta de {$user->name}.");
    }

    public function stop(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull(self::SESSION_KEY);

        if ($impersonatorId === null) {
            return to_route('dashboard');
        }

        $admin = User::query()->find($impersonatorId);

        if ($admin === null || ! $admin->hasRole(UserRole::Admin)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('error', 'Não foi possível voltar à conta de origem. Entre novamente.');
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return to_route('users.index')->with('success', 'Você voltou para a sua conta.');
    }
}
