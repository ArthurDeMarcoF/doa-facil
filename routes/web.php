<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\InstitutionRepresentativeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCampaignController;
use App\Http\Controllers\UserController;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/offline', 'offline')->withoutMiddleware('web')->name('home.offline');

Route::middleware('cache.headers:private;no_store')->group(function (): void {
    Route::get('/', [PublicCampaignController::class, 'index'])->name('home');
    Route::get('/campanhas', [PublicCampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campanhas/{campaign}', [PublicCampaignController::class, 'show'])
        ->whereNumber('campaign')
        ->name('campaigns.show');
    Route::get('/campanhas/{campaign}/imagem', [PublicCampaignController::class, 'image'])
        ->whereNumber('campaign')
        ->name('campaigns.image');
    Route::get('/campanhas/{campaign}/galeria/{image}', [PublicCampaignController::class, 'galleryImage'])
        ->whereNumber(['campaign', 'image'])
        ->scopeBindings()
        ->name('campaigns.gallery.image');
    Route::get('/campanhas/{campaign}/doar', [PublicCampaignController::class, 'donate'])
        ->whereNumber('campaign')
        ->name('campaigns.donate');
});

Route::middleware(['guest', 'cache.headers:no_store'])->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::view('/cadastro', 'auth.register')->name('register');
    Route::post('/cadastro', [AuthController::class, 'register'])->middleware('throttle:10,1,registration:');
});

Route::middleware(['auth', 'cache.headers:no_store'])->group(function (): void {
    Route::get('/painel', fn (Request $request) => to_route('dashboard.'.$request->user()->role->value))
        ->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/acesso/encerrar', [ImpersonationController::class, 'stop'])->name('impersonation.stop');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/perfil/senha', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password');
    Route::post('/perfil/foto', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:6,1,profile-avatar:')
        ->name('profile.avatar.update');
    Route::delete('/perfil/foto', [ProfileController::class, 'destroyAvatar'])
        ->name('profile.avatar.destroy');
    Route::view('/preferencias', 'account.preferences')->name('preferences');

    Route::get('/admin', DashboardController::class)
        ->middleware('role:admin')->name('dashboard.admin');
    Route::get('/instituicao', DashboardController::class)
        ->middleware('role:institution')->name('dashboard.institution');
    Route::get('/doador', DashboardController::class)
        ->middleware('role:donor')->name('dashboard.donor');

    Route::post('/campanhas/{campaign}/doacoes', [DonationController::class, 'store'])
        ->whereNumber('campaign')
        ->name('campaigns.donations.store');
    Route::post('/campanhas/{campaign}/doar', [DonationController::class, 'store'])
        ->whereNumber('campaign')
        ->name('campaigns.donate.store');

    Route::get('/doador/doacoes', [DonationController::class, 'mine'])
        ->can('viewOwn', Donation::class)
        ->name('donations.mine');
    Route::get('/doacoes/{donation}', [DonationController::class, 'show'])
        ->whereNumber('donation')
        ->name('donations.show');
    Route::patch('/doacoes/{donation}/cancelar', [DonationController::class, 'cancel'])
        ->whereNumber('donation')
        ->name('donations.cancel');

    Route::prefix('painel/doacoes')
        ->name('management.donations.')
        ->can('manageAny', Donation::class)
        ->group(function (): void {
            Route::get('/', [DonationController::class, 'index'])->name('index');
            Route::patch('/{donation}/confirmar', [DonationController::class, 'confirm'])
                ->whereNumber('donation')
                ->name('confirm');
        });

    Route::get('/instituicoes', [InstitutionController::class, 'index'])
        ->name('institutions.index');
    Route::get('/instituicoes/nova', [InstitutionController::class, 'create'])
        ->name('institutions.create');
    Route::post('/instituicoes', [InstitutionController::class, 'store'])
        ->name('institutions.store');
    Route::get('/instituicoes/{institution}', [InstitutionController::class, 'show'])
        ->whereNumber('institution')
        ->name('institutions.show');
    Route::get('/instituicoes/{institution}/editar', [InstitutionController::class, 'edit'])
        ->whereNumber('institution')
        ->name('institutions.edit');
    Route::match(['put', 'patch'], '/instituicoes/{institution}', [InstitutionController::class, 'update'])
        ->whereNumber('institution')
        ->name('institutions.update');

    Route::post('/instituicoes/{institution}/representantes', [InstitutionRepresentativeController::class, 'store'])
        ->whereNumber('institution')
        ->name('institutions.representatives.store');
    Route::delete('/instituicoes/{institution}/representantes/{user}', [InstitutionRepresentativeController::class, 'destroy'])
        ->whereNumber(['institution', 'user'])
        ->name('institutions.representatives.destroy');

    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('users.index');
    Route::post('/usuarios', [UserController::class, 'store'])
        ->name('users.store');
    Route::post('/usuarios/{user}/acessar', [ImpersonationController::class, 'start'])
        ->whereNumber('user')
        ->middleware('throttle:10,1')
        ->name('users.impersonate');
    Route::get('/usuarios/{user}/foto', [ProfileController::class, 'avatar'])
        ->whereNumber('user')
        ->withoutMiddleware('cache.headers:no_store')
        ->name('users.avatar');
    Route::match(['put', 'patch'], '/usuarios/{user}', [UserController::class, 'update'])
        ->whereNumber('user')
        ->name('users.update');
    Route::patch('/usuarios/{user}/situacao', [UserController::class, 'toggleActive'])
        ->whereNumber('user')
        ->name('users.toggle-active');

    Route::prefix('painel/campanhas')
        ->name('management.campaigns.')
        ->can('manageAny', Campaign::class)
        ->group(function (): void {
            Route::get('/', [CampaignController::class, 'index'])->name('index');
            Route::get('/nova', [CampaignController::class, 'create'])->name('create');
            Route::post('/', [CampaignController::class, 'store'])->name('store');
            Route::get('/{campaign}/editar', [CampaignController::class, 'edit'])
                ->whereNumber('campaign')->can('update', 'campaign')->name('edit');
            Route::patch('/{campaign}', [CampaignController::class, 'update'])
                ->whereNumber('campaign')->can('update', 'campaign')->name('update');
            Route::get('/{campaign}/imagem', [CampaignController::class, 'image'])
                ->whereNumber('campaign')->can('update', 'campaign')->name('image');
            Route::get('/{campaign}/galeria/{image}', [CampaignController::class, 'galleryImage'])
                ->whereNumber(['campaign', 'image'])->scopeBindings()->can('update', 'campaign')->name('gallery.image');
        });
});
