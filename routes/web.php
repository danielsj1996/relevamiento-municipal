<?php

use App\Http\Controllers\Admin\AdminCatalogoController;
use App\Http\Controllers\Admin\AdminUsuarioController;
use App\Http\Controllers\Admin\MapaController;
use App\Http\Controllers\Admin\NotificacionAdminController;
use App\Http\Controllers\Admin\ParticipacionAdminController;
use App\Http\Controllers\Admin\ReportesController;
use App\Http\Controllers\Admin\TenantSettingController;
use App\Http\Controllers\ParticipacionPublicaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Superadmin\TenantController as SuperadminTenantController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('portal.inicio');
})->name('inicio');

Route::view('/proyecto', 'portal.proyecto')->name('proyecto');
Route::get('/estadisticas', [ReportesController::class, 'publicas'])->name('estadisticas');
Route::view('/como-funciona', 'portal.como-funciona')->name('como-funciona');
Route::view('/preguntas-frecuentes', 'portal.faq')->name('faq');

Route::middleware('throttle:10,1')->group(function () {
    Route::get('/participar', [ParticipacionPublicaController::class, 'create'])->name('participar');
    Route::post('/participar', [ParticipacionPublicaController::class, 'store'])->name('participar.store');
});

Route::get('/seguimiento', [ParticipacionPublicaController::class, 'consultarSeguimiento'])
    ->middleware('throttle:30,1')
    ->name('seguimiento.consultar');

Route::post('/seguimiento', [ParticipacionPublicaController::class, 'buscarSeguimiento'])
    ->middleware('throttle:10,1')
    ->name('seguimiento.buscar');

Route::get('/seguimiento/{codigo}', [ParticipacionPublicaController::class, 'seguimiento'])
    ->middleware('throttle:30,1')
    ->name('seguimiento');

Route::get('/barrios-por-localidad', [ParticipacionPublicaController::class, 'barrios'])
    ->middleware('throttle:30,1')
    ->name('barrios.por-localidad');

Route::get('/dashboard', [ReportesController::class, 'dashboard'])
    ->middleware(['auth', 'role:administrador,operador,consulta'])
    ->name('dashboard');

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/notificaciones', [NotificacionAdminController::class, 'bandeja'])->name('notificaciones.index');
    Route::patch('/notificaciones/{notification}/leer', [NotificacionAdminController::class, 'marcarLeida'])
        ->whereUuid('notification')
        ->name('notificaciones.leer');
    Route::patch('/notificaciones/leer-todas', [NotificacionAdminController::class, 'marcarTodasLeidas'])
        ->name('notificaciones.leer-todas');

    Route::middleware('role:administrador')->group(function () {
        Route::get('/notificaciones/configuracion', [NotificacionAdminController::class, 'index'])->name('notificaciones.configuracion');
        Route::patch('/notificaciones/configuracion', [NotificacionAdminController::class, 'actualizarConfiguracion'])->name('notificaciones.configuracion.actualizar');
        Route::get('/catalogos', [AdminCatalogoController::class, 'index'])->name('catalogos.index');
        Route::post('/catalogos/localidades', [AdminCatalogoController::class, 'storeLocalidad'])->name('catalogos.localidades.store');
        Route::patch('/catalogos/localidades/{localidad}', [AdminCatalogoController::class, 'updateLocalidad'])->name('catalogos.localidades.update');
        Route::patch('/catalogos/localidades/{localidad}/estado', [AdminCatalogoController::class, 'toggleLocalidad'])->name('catalogos.localidades.estado');
        Route::post('/catalogos/barrios', [AdminCatalogoController::class, 'storeBarrio'])->name('catalogos.barrios.store');
        Route::patch('/catalogos/barrios/{barrio}', [AdminCatalogoController::class, 'updateBarrio'])->name('catalogos.barrios.update');
        Route::patch('/catalogos/barrios/{barrio}/estado', [AdminCatalogoController::class, 'toggleBarrio'])->name('catalogos.barrios.estado');
        Route::post('/catalogos/categorias', [AdminCatalogoController::class, 'storeCategoria'])->name('catalogos.categorias.store');
        Route::patch('/catalogos/categorias/{categoria}', [AdminCatalogoController::class, 'updateCategoria'])->name('catalogos.categorias.update');
        Route::patch('/catalogos/categorias/{categoria}/estado', [AdminCatalogoController::class, 'toggleCategoria'])->name('catalogos.categorias.estado');
        Route::get('/usuarios', [AdminUsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [AdminUsuarioController::class, 'store'])->name('usuarios.store');
        Route::patch('/usuarios/{user}/rol', [AdminUsuarioController::class, 'updateRole'])->name('usuarios.rol');
        Route::get('/apariencia', [TenantSettingController::class, 'edit'])->name('apariencia.edit');
        Route::patch('/apariencia', [TenantSettingController::class, 'update'])->name('apariencia.update');
    });

    Route::middleware('role:administrador,operador,consulta')->group(function () {
        Route::get('/mapa', [MapaController::class, 'index'])->name('mapa');
        Route::get('/reportes/excel', [ReportesController::class, 'excel'])->name('reportes.excel');
        Route::get('/reportes/pdf', [ReportesController::class, 'pdf'])->name('reportes.pdf');
    });

    Route::middleware('role:administrador,operador')->group(function () {
        Route::get('/participaciones', [ParticipacionAdminController::class, 'index'])->name('participaciones.index');
        Route::get('/participaciones/{participacion}', [ParticipacionAdminController::class, 'show'])->name('participaciones.show');
        Route::patch('/participaciones/{participacion}/estado', [ParticipacionAdminController::class, 'actualizarEstado'])->name('participaciones.estado');
        Route::patch('/participaciones/{participacion}/observaciones', [ParticipacionAdminController::class, 'actualizarObservaciones'])->name('participaciones.observaciones');
        Route::get('/adjuntos/{adjunto}/descargar', [ParticipacionAdminController::class, 'descargarAdjunto'])->name('adjuntos.descargar');
    });
});

Route::middleware(['auth', 'superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/organizaciones', [SuperadminTenantController::class, 'index'])->name('tenants.index');
    Route::get('/organizaciones/nueva', [SuperadminTenantController::class, 'create'])->name('tenants.create');
    Route::post('/organizaciones', [SuperadminTenantController::class, 'store'])->name('tenants.store');
    Route::get('/organizaciones/{tenant}', [SuperadminTenantController::class, 'show'])->name('tenants.show');
    Route::patch('/organizaciones/{tenant}/estado', [SuperadminTenantController::class, 'toggle'])->name('tenants.toggle');
    Route::delete('/organizaciones/{tenant}', [SuperadminTenantController::class, 'destroy'])->name('tenants.destroy');
    Route::delete('/organizaciones/{tenant}/usuarios/{userId}', [SuperadminTenantController::class, 'destroyUser'])->name('tenants.users.destroy');
    Route::patch('/organizaciones/{tenant}/usuarios/{userId}/municipio', [SuperadminTenantController::class, 'updateUserMunicipio'])->name('tenants.users.municipio');
    Route::post('/organizaciones/{tenant}/dominios', [SuperadminTenantController::class, 'storeDomain'])->name('tenants.domains.store');
    Route::put('/organizaciones/{tenant}/localidades', [SuperadminTenantController::class, 'syncLocalidades'])->name('tenants.localidades.sync');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
