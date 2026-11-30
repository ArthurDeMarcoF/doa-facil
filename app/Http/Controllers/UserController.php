<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $query = User::query()->with(['institutions' => fn ($q) => $q->orderBy('name')]);

        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $subQuery) use ($escaped): void {
                $subQuery->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        $role = $request->query('role');
        $role = is_string($role) && UserRole::tryFrom($role) ? $role : '';

        if ($role !== '') {
            $query->where('role', $role);
        }

        $status = $request->query('status');
        $status = is_string($status) ? trim($status) : '';

        if (in_array($status, ['active', '1', 'true'], true)) {
            $query->where('active', true);
            $status = 'active';
        } elseif (in_array($status, ['inactive', '0', 'false'], true)) {
            $query->where('active', false);
            $status = 'inactive';
        } else {
            $status = '';
        }

        $users = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $institutions = Institution::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'city', 'state', 'active']);

        return view('users.index', [
            'users' => $users,
            'institutions' => $institutions,
            'search' => $search,
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');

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
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'institution_ids' => ['nullable', 'array'],
            'institution_ids.*' => ['integer', 'exists:institutions,id'],
        ], [
            'name.required' => 'Informe o nome do representante.',
            'email.required' => 'Informe o e-mail do representante.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.required' => 'Informe a senha do representante.',
            'password.min' => 'A senha precisa ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha precisa ser igual à senha.',
            'institution_id.exists' => 'Selecione uma instituição válida.',
            'institution_ids.*.exists' => 'Selecione instituições válidas.',
        ]);

        $institutionIds = collect($data['institution_ids'] ?? [])
            ->when(! empty($data['institution_id']), fn ($collection) => $collection->push((int) $data['institution_id']))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        try {
            DB::transaction(function () use ($data, $institutionIds): void {
                $representative = new User([
                    'name' => trim($data['name']),
                    'email' => trim($data['email']),
                    'password' => Hash::make($data['password']),
                ]);
                $representative->role = UserRole::Institution;
                $representative->active = true;
                $representative->save();

                if ($institutionIds !== []) {
                    $representative->institutions()->sync($institutionIds);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'Já existe um usuário cadastrado com este e-mail.',
            ]);
        }

        return to_route('users.index')
            ->with('success', 'Usuário representante cadastrado com sucesso.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            'active' => ['sometimes', 'required', 'boolean'],
            'institution_ids' => ['sometimes', 'array'],
            'institution_ids.*' => ['integer', 'exists:institutions,id'],
        ], [
            'role.Illuminate\Validation\Rules\Enum' => 'Selecione um perfil de acesso válido.',
            'active.boolean' => 'Informe uma situação válida para o usuário.',
            'institution_ids.*.exists' => 'Selecione instituições válidas.',
        ]);

        $targetRole = isset($data['role']) ? UserRole::from($data['role']) : $user->role;
        $targetActive = array_key_exists('active', $data) ? (bool) $data['active'] : $user->active;

        $this->ensureSafePermissionChange($request->user(), $user, $targetRole, $targetActive);

        DB::transaction(function () use ($request, $user, $targetRole, $targetActive, $data): void {
            $user->role = $targetRole;
            $user->active = $targetActive;
            $user->save();

            if ($targetRole !== UserRole::Institution) {
                $user->institutions()->detach();
            } elseif ($request->has('institution_ids')) {
                $user->institutions()->sync($data['institution_ids'] ?? []);
            }
        });

        return back()->with('success', 'Permissões e dados de acesso do usuário atualizados com sucesso.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate(['active' => ['sometimes', 'required', 'boolean']], [
            'active.boolean' => 'Informe uma situação válida para o usuário.',
        ]);

        $targetActive = array_key_exists('active', $data)
            ? (bool) $data['active']
            : ! $user->active;

        $this->ensureSafePermissionChange($request->user(), $user, $user->role, $targetActive);

        $user->active = $targetActive;
        $user->save();

        $message = $user->active
            ? 'Usuário ativado com sucesso.'
            : 'Usuário inativado com sucesso.';

        return back()->with('success', $message);
    }

    private function ensureSafePermissionChange(
        User $actor,
        User $target,
        UserRole $newRole,
        bool $newActive,
    ): void {
        if ($actor->is($target)) {
            if (! $newActive) {
                throw ValidationException::withMessages([
                    'active' => 'Você não pode inativar sua própria conta.',
                ]);
            }

            if ($newRole !== UserRole::Admin) {
                throw ValidationException::withMessages([
                    'role' => 'Você não pode remover seu próprio perfil de administrador.',
                ]);
            }
        }

        $isCurrentlyActiveAdmin = $target->role === UserRole::Admin && $target->active;
        $willRemainActiveAdmin = $newRole === UserRole::Admin && $newActive;

        if ($isCurrentlyActiveAdmin && ! $willRemainActiveAdmin) {
            $otherActiveAdminExists = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('active', true)
                ->whereKeyNot($target->id)
                ->exists();

            if (! $otherActiveAdminExists) {
                throw ValidationException::withMessages([
                    'role' => 'O sistema deve manter pelo menos um administrador ativo.',
                ]);
            }
        }
    }
}
