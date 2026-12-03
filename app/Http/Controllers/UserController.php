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
            'name.string' => 'Informe um nome válido para o representante.',
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'email.required' => 'Informe o e-mail do representante.',
            'email.email' => 'Informe um e-mail válido.',
            'email.string' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.required' => 'Informe a senha do representante.',
            'password.string' => 'Informe uma senha válida.',
            'password.min' => 'A senha precisa ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha precisa ser igual à senha.',
            'institution_id.integer' => 'Selecione uma instituição válida.',
            'institution_id.exists' => 'Selecione uma instituição válida.',
            'institution_ids.array' => 'Selecione instituições válidas.',
            'institution_ids.*.integer' => 'Selecione instituições válidas.',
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
            'role.required' => 'Selecione um perfil de acesso.',
            'role.enum' => 'Selecione um perfil de acesso válido.',
            'active.required' => 'Informe a situação do usuário.',
            'active.boolean' => 'Informe uma situação válida para o usuário.',
            'institution_ids.array' => 'Selecione instituições válidas.',
            'institution_ids.*.integer' => 'Selecione instituições válidas.',
            'institution_ids.*.exists' => 'Selecione instituições válidas.',
        ]);

        DB::transaction(function () use ($request, $user, $data): void {
            [$actor, $target] = $this->lockUsersForAccessChange($request->user(), $user);
            $targetRole = isset($data['role']) ? UserRole::from($data['role']) : $target->role;
            $targetActive = array_key_exists('active', $data) ? (bool) $data['active'] : $target->active;

            $this->ensureSafePermissionChange($actor, $target, $targetRole, $targetActive);

            $target->role = $targetRole;
            $target->active = $targetActive;
            $target->save();

            if ($targetRole !== UserRole::Institution) {
                $target->institutions()->detach();
            } elseif (array_key_exists('institution_ids', $data)) {
                $target->institutions()->sync($data['institution_ids']);
            }
        }, attempts: 3);

        return back()->with('success', 'Permissões e dados de acesso do usuário atualizados com sucesso.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate(['active' => ['sometimes', 'required', 'boolean']], [
            'active.required' => 'Informe a situação do usuário.',
            'active.boolean' => 'Informe uma situação válida para o usuário.',
        ]);

        $active = DB::transaction(function () use ($request, $user, $data): bool {
            [$actor, $target] = $this->lockUsersForAccessChange($request->user(), $user);
            $targetActive = array_key_exists('active', $data) ? (bool) $data['active'] : ! $target->active;

            $this->ensureSafePermissionChange($actor, $target, $target->role, $targetActive);

            $target->active = $targetActive;
            $target->save();

            return $target->active;
        }, attempts: 3);

        return back()->with('success', $active ? 'Usuário ativado.' : 'Usuário inativado.');
    }

    private function lockUsersForAccessChange(User $actor, User $target): array
    {
        $users = User::query()
            ->orderBy('id')
            ->lockForUpdate()
            ->findOrFail([$actor->id, $target->id])
            ->keyBy('id');

        $lockedActor = $users->get($actor->id);
        Gate::forUser($lockedActor)->authorize('manage-users');

        return [$lockedActor, $users->get($target->id)];
    }

    private function ensureSafePermissionChange(
        User $actor,
        User $target,
        UserRole $newRole,
        bool $newActive,
    ): void {
        if (! $actor->is($target)) {
            return;
        }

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
}
