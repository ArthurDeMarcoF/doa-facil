<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetrics $metrics): View
    {
        $user = $request->user();

        return view('dashboard', [
            'title' => match ($user->role) {
                UserRole::Admin => 'Painel do administrador',
                UserRole::Institution => 'Painel da instituição',
                UserRole::Donor => 'Painel do doador',
            },
            'metrics' => $metrics->forUser($user),
        ]);
    }
}
