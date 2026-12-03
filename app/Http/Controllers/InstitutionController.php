<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public const array STATES = [
        'AC' => 'Acre',
        'AL' => 'Alagoas',
        'AP' => 'Amapá',
        'AM' => 'Amazonas',
        'BA' => 'Bahia',
        'CE' => 'Ceará',
        'DF' => 'Distrito Federal',
        'ES' => 'Espírito Santo',
        'GO' => 'Goiás',
        'MA' => 'Maranhão',
        'MT' => 'Mato Grosso',
        'MS' => 'Mato Grosso do Sul',
        'MG' => 'Minas Gerais',
        'PA' => 'Pará',
        'PB' => 'Paraíba',
        'PR' => 'Paraná',
        'PE' => 'Pernambuco',
        'PI' => 'Piauí',
        'RJ' => 'Rio de Janeiro',
        'RN' => 'Rio Grande do Norte',
        'RS' => 'Rio Grande do Sul',
        'RO' => 'Rondônia',
        'RR' => 'Roraima',
        'SC' => 'Santa Catarina',
        'SP' => 'São Paulo',
        'SE' => 'Sergipe',
        'TO' => 'Tocantins',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Institution::class);

        $user = $request->user();
        $query = Institution::query()->withCount('campaigns');

        if (! $user->hasRole(UserRole::Admin)) {
            $query->whereHas('representatives', fn (Builder $representatives) => $representatives->whereKey($user->id));
        }

        $search = $request->query('search', $request->query('name'));
        $search = is_string($search) ? trim($search) : '';

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where('name', 'like', "%{$escaped}%");
        }

        $status = $request->query('status', $request->query('active'));
        $status = is_scalar($status) ? trim((string) $status) : '';

        if (in_array($status, ['active', '1', 'true'], true)) {
            $query->where('active', true);
            $status = 'active';
        } elseif (in_array($status, ['inactive', '0', 'false'], true)) {
            $query->where('active', false);
            $status = 'inactive';
        } else {
            $status = '';
        }

        $institutions = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('institutions.index', [
            'institutions' => $institutions,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Institution::class);

        return view('institutions.create', [
            'institution' => new Institution(['active' => true, 'state' => 'SC']),
            'states' => self::STATES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Institution::class);

        $data = $this->validateInstitution($request, isAdmin: true);
        $data['active'] = array_key_exists('active', $data) ? (bool) $data['active'] : true;

        $institution = Institution::create($data);

        return to_route('institutions.edit', $institution)
            ->with('success', 'Instituição cadastrada com sucesso.');
    }

    public function show(Institution $institution): View
    {
        return $this->edit($institution);
    }

    public function edit(Institution $institution): View
    {
        Gate::authorize('update', $institution);

        $institution->loadCount('campaigns')->load([
            'representatives' => fn ($query) => $query->orderBy('name')->orderBy('id'),
        ]);

        $availableRepresentatives = collect();

        if (Gate::allows('manage-representatives')) {
            $linkedIds = $institution->representatives->pluck('id');

            $availableRepresentatives = User::query()
                ->where('role', UserRole::Institution->value)
                ->whereNotIn('id', $linkedIds)
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'email', 'active']);
        }

        return view('institutions.edit', [
            'institution' => $institution,
            'states' => self::STATES,
            'availableRepresentatives' => $availableRepresentatives,
        ]);
    }

    public function update(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('update', $institution);

        $isAdmin = $request->user()->hasRole(UserRole::Admin);
        $data = $this->validateInstitution($request, isAdmin: $isAdmin);

        if ($isAdmin && array_key_exists('active', $data)) {
            $data['active'] = (bool) $data['active'];
        } else {
            unset($data['active']);
        }

        $institution->update($data);

        return to_route('institutions.edit', $institution)
            ->with('success', 'Dados da instituição atualizados com sucesso.');
    }

    private function validateInstitution(Request $request, bool $isAdmin): array
    {
        if (is_string($request->input('state'))) {
            $request->merge(['state' => Str::upper(trim($request->input('state')))]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'document' => ['nullable', 'string', 'max:32'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'size:2', Rule::in(array_keys(self::STATES))],
            'address' => ['nullable', 'string', 'max:255'],
            'active' => $isAdmin ? ['sometimes', 'boolean'] : ['prohibited'],
        ];

        $validated = $request->validate($rules, [
            'name.required' => 'Informe o nome da instituição.',
            'name.string' => 'Informe um nome válido para a instituição.',
            'name.max' => 'O nome da instituição deve ter no máximo 255 caracteres.',
            'description.required' => 'Informe a descrição da instituição.',
            'description.string' => 'Descreva a instituição em texto.',
            'description.max' => 'A descrição deve ter no máximo 5.000 caracteres.',
            'document.string' => 'Informe um documento válido.',
            'document.max' => 'O documento deve ter no máximo 32 caracteres.',
            'phone.required' => 'Informe o telefone da instituição.',
            'phone.string' => 'Informe um telefone válido para a instituição.',
            'phone.max' => 'O telefone deve ter no máximo 32 caracteres.',
            'email.required' => 'Informe o e-mail da instituição.',
            'email.email' => 'Informe um e-mail válido para a instituição.',
            'email.string' => 'Informe um e-mail válido para a instituição.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'city.required' => 'Informe a cidade da instituição.',
            'city.string' => 'Informe uma cidade válida para a instituição.',
            'city.max' => 'O nome da cidade deve ter no máximo 255 caracteres.',
            'state.required' => 'Selecione o estado (UF) da instituição.',
            'state.string' => 'Selecione uma unidade federativa válida.',
            'state.size' => 'O estado deve conter a sigla de 2 letras (UF).',
            'state.in' => 'Selecione uma unidade federativa válida.',
            'address.string' => 'Informe um endereço válido.',
            'address.max' => 'O endereço deve ter no máximo 255 caracteres.',
            'active.boolean' => 'Informe uma situação válida para a instituição.',
            'active.prohibited' => 'Somente administradores podem alterar a situação da instituição.',
        ]);

        foreach (['name', 'description', 'phone', 'email', 'city'] as $requiredString) {
            $validated[$requiredString] = trim($validated[$requiredString]);
        }

        foreach (['document', 'address'] as $optionalString) {
            if (isset($validated[$optionalString]) && is_string($validated[$optionalString])) {
                $trimmed = trim($validated[$optionalString]);
                $validated[$optionalString] = $trimmed !== '' ? $trimmed : null;
            }
        }

        return $validated;
    }
}
