<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSystemController;
use App\Http\Controllers\AlarmController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BloodController;
use App\Http\Controllers\CheckupController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\DoseController;
use App\Http\Controllers\EmergencyController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\FirstAidController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\KeyController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Support\DemoWorld;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Open to everyone
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'landing'])->name('home');
Route::get('rules', [HomeController::class, 'rules'])->name('rules');
Route::get('check', [HomeController::class, 'check'])->name('check');
Route::post('language/{language}', [HomeController::class, 'language'])->whereIn('language', ['bn', 'en'])->name('language');
Route::post('start', [GuestController::class, 'start'])->middleware('throttle:start')->name('start');       // use the app without an account
Route::get('contact', [ContactController::class, 'show'])->name('contact');
Route::post('contact', [ContactController::class, 'send'])->middleware('throttle:email');
Route::post('demo/{role}', [DemoController::class, 'start'])->whereIn('role', DemoWorld::ROLES)->middleware('throttle:demo')->name('demo');
Route::get('first-aid', [FirstAidController::class, 'index'])->name('first-aid');
Route::get('first-aid/{topic}', [FirstAidController::class, 'show'])->name('first-aid.show');
Route::get('blood', [BloodController::class, 'index'])->name('blood');
Route::get('card/{code}', [EmergencyController::class, 'card'])->middleware('throttle:public')->name('card');
Route::view('offline', 'offline')->name('offline');
Route::get('manifest.webmanifest', [HomeController::class, 'manifest'])->name('manifest');

/*
|--------------------------------------------------------------------------
| Log in and register: for visitors, also when they already use the app without an account
|--------------------------------------------------------------------------
*/

Route::middleware('visitor')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('login/key', [KeyController::class, 'ask'])->name('key');                                    // the second step of the admin
    Route::post('login/key', [KeyController::class, 'check'])->middleware('throttle:key');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::get('register/code', [AuthController::class, 'showCode'])->name('register.code');
    Route::post('register/code', [AuthController::class, 'confirm'])->middleware('throttle:code');
    Route::post('register/code/again', [AuthController::class, 'sendCodeAgain'])->name('register.again');
    Route::get('auth/google', [GoogleController::class, 'go'])->name('google');
    Route::get('auth/google/callback', [GoogleController::class, 'back'])->middleware('throttle:public')->name('google.back');
    Route::get('forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:email')->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'reset'])->middleware('throttle:login')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::patch('account', [AccountController::class, 'update'])->name('account.update');
    Route::put('account/password', [AccountController::class, 'password'])->middleware('throttle:login')->name('account.password');
    Route::delete('account', [AccountController::class, 'destroy'])->middleware('throttle:login')->name('account.destroy');

    Route::get('account/address', [AddressController::class, 'show'])->name('address');
    Route::post('account/address', [AddressController::class, 'send'])->middleware('throttle:email');
    Route::get('account/address/code', [AddressController::class, 'code'])->name('address.code');
    Route::post('account/address/code', [AddressController::class, 'confirm'])->middleware('throttle:code');
    Route::post('account/address/again', [AddressController::class, 'again'])->name('address.again');
});

/*
|--------------------------------------------------------------------------
| Family members
|--------------------------------------------------------------------------
| Every route about a person checks App\Policies\PersonPolicy:
| view (read), manage (add and change) or own (decide who may see it).
| "known" is on everything that reaches other people: it needs an account with a proven email address.
*/

Route::middleware(['auth', 'role:member'])->group(function () {
    Route::get('app/{page?}', [PersonController::class, 'home'])->whereIn('page', ['log', 'medicines', 'emergency'])->name('app');
    Route::get('people/new', [PersonController::class, 'create'])->name('person.create');
    Route::post('people', [PersonController::class, 'store'])->name('person.store');

    Route::post('sample', [DemoController::class, 'newSample'])->middleware('throttle:invite')->name('sample.store');
    Route::delete('sample', [DemoController::class, 'removeSample'])->name('sample.destroy');

    Route::get('invite/{token}', [InviteController::class, 'show'])->middleware(['throttle:public', 'known'])->name('invite');
    Route::post('invite/{token}', [InviteController::class, 'accept'])->middleware(['throttle:public', 'known'])->name('invite.accept');

    Route::post('reminders', [ReminderController::class, 'store'])->middleware('known')->name('reminders.store');
    Route::delete('reminders', [ReminderController::class, 'destroy'])->name('reminders.destroy');
    Route::get('reminders/due', [ReminderController::class, 'due'])->name('reminders.due');

    Route::get('dose', [MedicineController::class, 'read'])->name('dose.read');

    // The blood bank. Whose card, request or answer it is comes from the login, never from the address.
    Route::prefix('blood')->group(function () {
        Route::post('requests', [BloodController::class, 'ask'])->middleware(['throttle:blood', 'known'])->name('blood.ask');
        Route::post('requests/{id}/close', [BloodController::class, 'close'])->name('blood.close');
        Route::post('requests/{id}/answer', [BloodController::class, 'answer'])->middleware(['throttle:blood', 'known'])->name('blood.answer');
        Route::delete('requests/{id}/answer', [BloodController::class, 'takeBack'])->name('blood.take-back');
        Route::put('card', [BloodController::class, 'saveCard'])->middleware('known')->name('donor.save');
        Route::patch('card', [BloodController::class, 'tapCard'])->name('donor.tap');
        Route::delete('card', [BloodController::class, 'deleteCard'])->name('donor.delete');
    });

    // scopeBindings: a reading or a medicine in the address has to belong to the person in the address.
    Route::prefix('people/{person}')->scopeBindings()->group(function () {

        Route::middleware('can:view,person')->group(function () {
            Route::get('/', [PersonController::class, 'today'])->name('today');
            Route::get('readings', [ReadingController::class, 'index'])->name('records');             // a page, or JSON for a program
            Route::get('readings.csv', [ReadingController::class, 'export'])->name('records.export');
            Route::get('readings/{reading}', [ReadingController::class, 'show'])->name('reading.show');
            Route::get('medicines', [MedicineController::class, 'index'])->name('medicines');
            Route::get('stock', [StockController::class, 'index'])->name('stock');
            Route::get('alarms', [AlarmController::class, 'index'])->name('alarms');
            Route::get('alarms.ics', [AlarmController::class, 'calendar'])->name('alarms.calendar');
            Route::get('doctors', [CheckupController::class, 'index'])->name('checkups');
            Route::get('family', [FamilyController::class, 'index'])->name('family');
            Route::delete('family/me', [FamilyController::class, 'leave'])->name('family.leave');
            Route::get('emergency', [EmergencyController::class, 'index'])->name('emergency');
            Route::get('report', ReportController::class)->name('report');
        });

        Route::middleware('can:manage,person')->group(function () {
            Route::get('edit', [PersonController::class, 'edit'])->name('person.edit');
            Route::put('/', [PersonController::class, 'update'])->name('person.update');

            Route::get('log', [ReadingController::class, 'create'])->name('reading.create');
            Route::post('readings', [ReadingController::class, 'store'])->name('reading.store');
            Route::get('readings/{reading}/edit', [ReadingController::class, 'edit'])->name('reading.edit');
            Route::put('readings/{reading}', [ReadingController::class, 'update'])->name('reading.update');
            Route::delete('readings/{reading}', [ReadingController::class, 'destroy'])->name('reading.destroy');

            Route::post('doses', [DoseController::class, 'store'])->name('dose.store');
            Route::delete('doses', [DoseController::class, 'destroy'])->name('dose.destroy');
            Route::put('alarms', [AlarmController::class, 'update'])->name('alarms.update');

            Route::get('medicines/new', [MedicineController::class, 'create'])->name('medicine.create');
            Route::post('medicines', [MedicineController::class, 'store'])->name('medicine.store');
            Route::get('medicines/{medicine}', [MedicineController::class, 'edit'])->name('medicine.edit');
            Route::put('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicine.update');
            Route::delete('medicines/{medicine}', [MedicineController::class, 'destroy'])->name('medicine.destroy');
            Route::post('medicines/{medicine}/stop', [MedicineController::class, 'stop'])->name('medicine.stop');
            Route::delete('medicines/{medicine}/stop', [MedicineController::class, 'resume'])->name('medicine.resume');

            Route::post('medicines/{medicine}/stock', [StockController::class, 'bought'])->name('stock.bought');
            Route::put('medicines/{medicine}/stock', [StockController::class, 'counted'])->name('stock.counted');
            Route::delete('stock/{stockEntry}', [StockController::class, 'undo'])->name('stock.undo');

            Route::get('prescription', [PrescriptionController::class, 'show'])->name('prescription');
            Route::post('prescription', [PrescriptionController::class, 'read'])->middleware('throttle:scan')->name('prescription.read');
            Route::put('prescription', [PrescriptionController::class, 'save'])->name('prescription.save');
            Route::delete('prescription', [PrescriptionController::class, 'forget'])->name('prescription.forget');

            Route::post('checkups/{checkup}/close', [CheckupController::class, 'close'])->name('checkup.close');
            Route::post('checkups/{checkup}/complaint', [CheckupController::class, 'complain'])->middleware('throttle:ask')->name('checkup.complaint');

            Route::post('contacts', [EmergencyController::class, 'store'])->name('contact.store');
            Route::delete('contacts/{contact}', [EmergencyController::class, 'destroy'])->name('contact.destroy');
        });

        Route::middleware('can:own,person')->group(function () {
            Route::delete('/', [PersonController::class, 'destroy'])->name('person.destroy');
            Route::post('invites', [InviteController::class, 'store'])->middleware(['throttle:invite', 'known'])->name('invite.create');
            Route::delete('invites/{invite}', [InviteController::class, 'destroy'])->name('invite.cancel');
            Route::patch('access/{access}', [FamilyController::class, 'change'])->name('access.change');
            Route::delete('access/{access}', [FamilyController::class, 'remove'])->name('access.remove');
            Route::post('emergency/card', [EmergencyController::class, 'toggle'])->middleware('known')->name('card.toggle');
        });
    });

    // Asking a doctor: the doctor does not belong to the person, so these stay outside the group above.
    Route::middleware('can:manage,person')->group(function () {
        Route::get('people/{person}/ask/{doctor}', [CheckupController::class, 'create'])->name('checkup.create');
        Route::post('people/{person}/ask/{doctor}', [CheckupController::class, 'store'])->middleware('throttle:ask')->name('checkup.store');
    });
});

/*
|--------------------------------------------------------------------------
| Doctors
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:doctor'])->group(function () {
    Route::get('desk', [DeskController::class, 'index'])->name('desk');
    Route::post('desk/papers', [DeskController::class, 'papers'])->middleware('throttle:upload')->name('desk.papers');
    Route::get('desk/{checkup}', [DeskController::class, 'show'])->name('desk.show');
    Route::post('desk/{checkup}', [DeskController::class, 'answer'])->name('desk.answer');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('key', [KeyController::class, 'create'])->name('key.new');
    Route::post('key', [KeyController::class, 'store'])->middleware('throttle:key');
});

Route::middleware(['auth', 'role:admin', 'second'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin');
    Route::post('complaints/{complaint}', [AdminController::class, 'complaint'])->name('admin.complaint');

    Route::get('doctors', [AdminController::class, 'doctors'])->name('admin.doctors');
    Route::get('doctors/{doctor}/certificate', [AdminController::class, 'certificate'])->name('admin.certificate');
    Route::post('doctors/{doctor}', [AdminController::class, 'decide'])->name('admin.decide');

    Route::get('accounts', [AdminAccountController::class, 'index'])->name('admin.accounts');
    Route::post('accounts/{user}/block', [AdminAccountController::class, 'block'])->name('admin.block');
    Route::delete('accounts/{user}/block', [AdminAccountController::class, 'unblock'])->name('admin.unblock');

    Route::get('system', AdminSystemController::class)->name('admin.system');
});
