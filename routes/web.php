<?php

use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\AccessController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DishController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\HourController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ReservationOriginController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TextController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/media/{file}', function (string $file) {
    abort_unless(preg_match('/^[A-Za-z0-9._-]+$/', $file), 404);
    abort_unless(in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true), 404);
    $path = base_path('media' . DIRECTORY_SEPARATOR . $file);
    abort_unless(is_file($path), 404);

    return response()->file($path, ['Cache-Control' => 'public, max-age=86400']);
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/grupos', [PageController::class, 'grupos'])->name('grupos');
Route::get('/ubicacion', [PageController::class, 'ubicacion'])->name('ubicacion');
Route::get('/contacto', [PageController::class, 'contacto'])->name('contacto');

Route::get('/reservar', [ReservationController::class, 'create'])->name('reservar');
Route::post('/reservar', [ReservationController::class, 'store'])->name('reservar.store');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/calendar', fn () => redirect()->route('admin.calendar'))
    ->middleware('auth')
    ->name('calendar.alias');

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->middleware('admin.permission:dashboard')->name('admin.dashboard');
    Route::get('/platos', [DishController::class, 'index'])->middleware('admin.permission:dishes')->name('admin.dishes');
    Route::post('/platos', [DishController::class, 'store'])->middleware('admin.permission:dishes')->name('admin.dishes.store');
    Route::delete('/platos/{dish}', [DishController::class, 'destroy'])->middleware('admin.permission:dishes')->name('admin.dishes.destroy');

    Route::get('/calendario', [CalendarController::class, 'index'])->middleware('admin.permission:calendar')->name('admin.calendar');
    Route::post('/calendario/reservas', [AdminReservationController::class, 'store'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.store');
    Route::patch('/calendario/reservas/{reservation}/estado', [AdminReservationController::class, 'updateStatus'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.status');
    Route::patch('/calendario/reservas/{reservation}/contactos', [AdminReservationController::class, 'updateContactCount'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.contacts');
    Route::patch('/calendario/reservas/{reservation}/observaciones', [AdminReservationController::class, 'updateComments'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.notes');
    Route::patch('/calendario/reservas/{reservation}/vista', [AdminReservationController::class, 'markSeen'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.seen');
    Route::post('/calendario/notificaciones/leer', [AdminReservationController::class, 'markAllSeen'])->middleware('admin.permission:calendar')->name('admin.calendar.notifications.read');
    Route::patch('/calendario/reservas/{reservation}', [AdminReservationController::class, 'update'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.update');
    Route::delete('/calendario/reservas/{reservation}', [AdminReservationController::class, 'destroy'])->middleware('admin.permission:calendar')->name('admin.calendar.reservations.destroy');
    Route::get('/calendario/origenes', [ReservationOriginController::class, 'index'])->middleware('admin.permission:calendar')->name('admin.calendar.origins');
    Route::post('/calendario/origenes', [ReservationOriginController::class, 'store'])->middleware('admin.permission:calendar')->name('admin.calendar.origins.store');
    Route::delete('/calendario/origenes/{reservationOrigin}', [ReservationOriginController::class, 'destroy'])->middleware('admin.permission:calendar')->name('admin.calendar.origins.destroy');
    Route::get('/clientes', [ClientController::class, 'index'])->middleware('admin.permission:clients')->name('admin.clients');

    Route::get('/configuracion', [AccessController::class, 'settings'])->middleware('admin.permission:any,users,hours,profile,content,texts')->name('admin.settings');
    Route::get('/configuracion/usuarios', [AccessController::class, 'users'])->middleware('admin.permission:users')->name('admin.users.index');
    Route::post('/configuracion/usuarios', [AccessController::class, 'storeUser'])->middleware('admin.permission:users')->name('admin.users.store');
    Route::patch('/configuracion/usuarios/{user}', [AccessController::class, 'updateUser'])->middleware('admin.permission:users')->name('admin.users.update');
    Route::delete('/configuracion/usuarios/{user}', [AccessController::class, 'destroyUser'])->middleware('admin.permission:users')->name('admin.users.destroy');
    Route::post('/configuracion/roles', [AccessController::class, 'storeRole'])->middleware('admin.permission:users')->name('admin.roles.store');
    Route::patch('/configuracion/roles/{role}', [AccessController::class, 'updateRole'])->middleware('admin.permission:users')->name('admin.roles.update');
    Route::delete('/configuracion/roles/{role}', [AccessController::class, 'destroyRole'])->middleware('admin.permission:users')->name('admin.roles.destroy');
    Route::get('/clientes/{client}/detalle', [ClientController::class, 'show'])->middleware('admin.permission:clients')->name('admin.clients.show');
    Route::patch('/clientes/{client}/notas', [ClientController::class, 'updateNotes'])->middleware('admin.permission:clients')->name('admin.clients.notes');

    Route::get('/perfil', [ProfileController::class, 'edit'])->middleware('admin.permission:profile')->name('admin.profile');
    Route::post('/perfil', [ProfileController::class, 'update'])->middleware('admin.permission:profile')->name('admin.profile.update');

    Route::get('/galeria', [GalleryController::class, 'index'])->middleware('admin.permission:gallery')->name('admin.gallery');
    Route::post('/galeria', [GalleryController::class, 'store'])->middleware('admin.permission:gallery')->name('admin.gallery.store');
    Route::delete('/galeria/{galleryImage}', [GalleryController::class, 'destroy'])->middleware('admin.permission:gallery')->name('admin.gallery.destroy');

    Route::get('/testimonios', [TestimonialController::class, 'index'])->middleware('admin.permission:testimonials')->name('admin.testimonials');
    Route::post('/testimonios', [TestimonialController::class, 'store'])->middleware('admin.permission:testimonials')->name('admin.testimonials.store');
    Route::post('/testimonios/importar-google', [TestimonialController::class, 'import'])->middleware('admin.permission:testimonials')->name('admin.testimonials.import');
    Route::patch('/testimonios/{testimonial}/visibilidad', [TestimonialController::class, 'toggle'])->middleware('admin.permission:testimonials')->name('admin.testimonials.toggle');
    Route::delete('/testimonios/{testimonial}', [TestimonialController::class, 'destroy'])->middleware('admin.permission:testimonials')->name('admin.testimonials.destroy');

    Route::get('/horarios', [HourController::class, 'edit'])->middleware('admin.permission:hours')->name('admin.hours');
    Route::post('/horarios', [HourController::class, 'update'])->middleware('admin.permission:hours')->name('admin.hours.update');

    Route::get('/contenido', [ContentController::class, 'edit'])->middleware('admin.permission:content')->name('admin.content');
    Route::post('/contenido', [ContentController::class, 'update'])->middleware('admin.permission:content')->name('admin.content.update');

    Route::get('/textos', [TextController::class, 'edit'])->middleware('admin.permission:texts')->name('admin.texts');
    Route::post('/textos', [TextController::class, 'update'])->middleware('admin.permission:texts')->name('admin.texts.update');
});
