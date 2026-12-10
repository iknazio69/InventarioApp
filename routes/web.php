<?php

use App\Http\Controllers\LoteController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

// Los ids de las rutas deben ser números.
Route::pattern('producto', '[0-9]+');
Route::pattern('lote', '[0-9]+');
Route::pattern('proveedor', '[0-9]+');
Route::pattern('ordenes_compra', '[0-9]+');
Route::pattern('usuario', '[0-9]+');
Route::pattern('categoria', '[0-9]+');
Route::pattern('solicitud', '[0-9]+');

Route::view('/', 'welcome');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {

    // Todos los roles
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notificaciones', [NotificacionController::class, 'index'])->name('notificaciones.index');
    Route::get('/notificaciones/resumen', [NotificacionController::class, 'resumen'])->name('notificaciones.resumen');
    Route::get('/notificaciones/{id}/abrir', [NotificacionController::class, 'abrir'])->name('notificaciones.abrir');
    Route::post('/notificaciones/leer-todas', [NotificacionController::class, 'leerTodas'])->name('notificaciones.leer-todas');

    // Lectura: todos los roles menos el asistente
    Route::middleware('role:admin|bodega|comprador|auditor')->group(function () {

        Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
        Route::get('/lotes', [LoteController::class, 'index'])->name('lotes.index');
        Route::get('/movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
        Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');

        // Órdenes de compra: listado, detalle, PDF y documento de respaldo
        Route::get('/ordenes-compra', [OrdenCompraController::class, 'index'])->name('ordenes-compra.index');

        Route::get('/ordenes-compra/{ordenes_compra}', [OrdenCompraController::class, 'show'])
            ->name('ordenes-compra.show');

        Route::get('/ordenes-compra/{ordenes_compra}/pdf', [OrdenCompraController::class, 'descargar'])
            ->name('ordenes-compra.pdf');

        Route::get('/ordenes-compra/{ordenes_compra}/documento', [OrdenCompraController::class, 'documento'])
            ->name('ordenes-compra.documento');
    });

    // Asistente: insumos disponibles, solicitudes y chat
    Route::middleware('role:asistente')->group(function () {

        Route::get('/insumos', [SolicitudController::class, 'catalogo'])->name('insumos.index');
        Route::post('/solicitudes', [SolicitudController::class, 'store'])->name('solicitudes.store');
        Route::post('/solicitudes/{solicitud}/cancelar', [SolicitudController::class, 'cancelar'])->name('solicitudes.cancelar');

        Route::post('/chat/mensaje', [ChatController::class, 'mensaje'])
            ->middleware('throttle:60,1')
            ->name('chat.mensaje');
    });

    // Ver solicitudes: el asistente solo ve las suyas
    Route::middleware('role:asistente|bodega|admin|auditor')->group(function () {

        Route::get('/solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index');
        Route::get('/solicitudes/{solicitud}', [SolicitudController::class, 'show'])->name('solicitudes.show');
    });

    // Productos, lotes, movimientos, recepción y solicitudes: admin y bodega
    Route::middleware('role:admin|bodega')->group(function () {

        Route::get('/productos/inactivos', [ProductoController::class, 'inactivos'])->name('productos.inactivos');
        Route::patch('/productos/{producto}/reactivar', [ProductoController::class, 'reactivar'])->name('productos.reactivar');

        Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
        Route::get('/productos/{producto}/editar', [ProductoController::class, 'edit'])->name('productos.edit');
        Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
        Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');

        // Gestión de lotes
        Route::get('/lotes/crear', [LoteController::class, 'create'])->name('lotes.create');
        Route::post('/lotes', [LoteController::class, 'store'])->name('lotes.store');

        // Recepción de órdenes de compra
        Route::get('/ordenes-compra/{ordenes_compra}/recepcion', [RecepcionController::class, 'mostrar'])
            ->name('ordenes-compra.recepcion');

        Route::post('/ordenes-compra/{ordenes_compra}/recepcion/lotes', [RecepcionController::class, 'guardarLote'])
            ->name('ordenes-compra.recepcion.lotes');

        Route::post('/ordenes-compra/{ordenes_compra}/recepcion/finalizar', [RecepcionController::class, 'finalizar'])
            ->name('ordenes-compra.recepcion.finalizar');

        Route::post('/movimientos', [MovimientoController::class, 'store'])->name('movimientos.store');

        Route::resource('categorias', CategoriaController::class)->except(['show']);

        // Atender solicitudes de insumos
        Route::post('/solicitudes/{solicitud}/atender', [SolicitudController::class, 'atender'])->name('solicitudes.atender');
        Route::post('/solicitudes/{solicitud}/rechazar', [SolicitudController::class, 'rechazar'])->name('solicitudes.rechazar');
    });

    // Proveedores y órdenes de compra: admin y comprador
    Route::middleware('role:admin|comprador')->group(function () {

        Route::post('/proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
        Route::get('/proveedores/{proveedor}/editar', [ProveedorController::class, 'edit'])->name('proveedores.edit');
        Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update'])->name('proveedores.update');
        Route::delete('/proveedores/{proveedor}', [ProveedorController::class, 'destroy'])->name('proveedores.destroy');

        Route::post('/ordenes-compra', [OrdenCompraController::class, 'store'])->name('ordenes-compra.store');
        Route::get('/ordenes-compra/{ordenes_compra}/editar', [OrdenCompraController::class, 'edit'])->name('ordenes-compra.edit');
        Route::put('/ordenes-compra/{ordenes_compra}', [OrdenCompraController::class, 'update'])->name('ordenes-compra.update');
        Route::delete('/ordenes-compra/{ordenes_compra}', [OrdenCompraController::class, 'destroy'])->name('ordenes-compra.destroy');

        // Flujo de órdenes de compra
        Route::post('/ordenes-compra/{ordenes_compra}/revision', [OrdenCompraController::class, 'enviarARevision'])
            ->name('ordenes-compra.revision');

        Route::post('/ordenes-compra/{ordenes_compra}/enviada', [OrdenCompraController::class, 'marcarEnviada'])
            ->name('ordenes-compra.enviada');
    });

    // Gestión de usuarios y aprobación de órdenes: solo admin
    Route::middleware('role:admin')->group(function () {

        // Aprobar o rechazar órdenes de compra
        Route::post('/ordenes-compra/{ordenes_compra}/aprobar', [OrdenCompraController::class, 'aprobar'])
            ->name('ordenes-compra.aprobar');

        Route::post('/ordenes-compra/{ordenes_compra}/rechazar', [OrdenCompraController::class, 'rechazar'])
            ->name('ordenes-compra.rechazar');

        // Gestión de usuarios
        Route::get('/usuarios', [UserController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/crear', [UserController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UserController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{usuario}/editar', [UserController::class, 'edit'])->name('usuarios.edit');
        Route::put('/usuarios/{usuario}', [UserController::class, 'update'])->name('usuarios.update');
        Route::delete('/usuarios/{usuario}', [UserController::class, 'destroy'])->name('usuarios.destroy');
    });

    // Auditoría: admin y auditor
    Route::middleware('role:admin|auditor')->group(function () {

        // Resumen
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('/auditoria/exportar', [AuditoriaController::class, 'exportar'])->name('auditoria.exportar');

        // Registro de accesos
        Route::get('/auditoria/accesos', [BitacoraController::class, 'accesos'])->name('auditoria.accesos');
        Route::get('/auditoria/accesos/exportar', [BitacoraController::class, 'exportarAccesos'])->name('auditoria.accesos.exportar');

        // Registro de actividad
        Route::get('/auditoria/actividad', [BitacoraController::class, 'actividad'])->name('auditoria.actividad');
        Route::get('/auditoria/actividad/exportar', [BitacoraController::class, 'exportarActividad'])->name('auditoria.actividad.exportar');
    });
});

require __DIR__.'/auth.php';