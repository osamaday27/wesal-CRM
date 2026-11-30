<?php

use App\Http\Controllers\Application_settings\application_settingsController;
use App\Http\Controllers\Application_settings\CurrenciesController;
use App\Http\Controllers\Application_settings\Nationalities_settingsController;
use App\Http\Controllers\dashbord\dashbordController;
use App\Http\Controllers\Finance\TransactionsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Wesal\ClientsController;
use App\Http\Controllers\Wesal\ContractsController;
use App\Http\Controllers\Wesal\EmployeesController;
use App\Http\Controllers\Wesal\FinanceController;
use App\Http\Controllers\Wesal\NotificationsController;
use App\Http\Controllers\Wesal\OffersController;
use App\Http\Controllers\Wesal\ProjectsController;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

// Auth screens: own locale handling (they sit outside the localized group).
Route::middleware('auth.locale')->group(function () {
    Auth::routes(['verify' => true, 'register' => false]);

    Route::get('/', function () {
        return Auth::check() ? redirect(RouteServiceProvider::HOME) : redirect()->route('login');
    });
});

Route::group(
    [
        'prefix'     => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'auth', 'verified'],
    ],
    function () {
        // ---------------- Users & roles ----------------
        Route::resource('users', UserController::class);
        Route::resource('roles', RoleController::class);
        Route::post('/profile/update', [UserController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/change-password', [UserController::class, 'changePassword'])
            ->middleware('throttle:6,1')->name('profile.change-password');

        // ---------------- Finance ----------------
        Route::prefix('finance')->name('finance.')->group(function () {
            Route::get('settings', [FinanceController::class, 'settings'])->name('settings');
            Route::get('/', [FinanceController::class, 'index'])->name('index');
            Route::get('overview', [FinanceController::class, 'index'])->name('accounts.index');
            Route::get('accounts', [FinanceController::class, 'accounts'])->name('accounts.manage');
            Route::get('accounts/{account}', [FinanceController::class, 'editAccount'])->whereNumber('account')->name('accounts.edit');
            Route::get('items', [FinanceController::class, 'items'])->name('items.index');
            Route::get('items/{item}', [FinanceController::class, 'editItem'])->whereNumber('item')->name('items.edit');

            Route::get('transactions', [TransactionsController::class, 'index'])->name('transactions.index');
            Route::get('transactions/create/expense', [TransactionsController::class, 'createExpense'])->name('transactions.create.expense');
            Route::get('transactions/create/income', [TransactionsController::class, 'createIncome'])->name('transactions.create.income');
            Route::get('transactions/edit/{transaction}', [TransactionsController::class, 'edit'])->whereNumber('transaction')->name('transactions.edit');
            Route::get('transactions/show/{transaction}', [TransactionsController::class, 'show'])->whereNumber('transaction')->name('transactions.show');
        });

        // ---------------- Application settings (legacy module) ----------------
        Route::group(['namespace' => 'Application_settings', 'middleware' => 'permission:settings'], function () {
            Route::resource('countries', 'CountriesController');
            Route::get('/city/{id}', 'CityController@getGovernment')->whereNumber('id');
            Route::resource('city', 'CityController');
            Route::resource('government', 'GovernmentController');
            Route::get('/area/{id}', 'areaController@getcity')->whereNumber('id');
            Route::resource('area', 'areaController');
            Route::resource('settings_type', 'SettingsTypeController');
            Route::resource('settings', application_settingsController::class);
            Route::resource('currencies', CurrenciesController::class);
            Route::resource('nationalities_settings', Nationalities_settingsController::class);
        });

        // ---------------- Wesal CRM core ----------------
        Route::post('clients/export', [ClientsController::class, 'export'])->middleware('throttle:3,1')->name('clients.export');
        Route::resource('clients', ClientsController::class)->except(['store', 'update']);
        Route::resource('projects', ProjectsController::class)->only(['index', 'create', 'show', 'edit']);

        Route::get('offers/followup/{offer}', [OffersController::class, 'followup'])->whereNumber('offer')->name('offers.followup');
        Route::get('offers/{offer}/status', [OffersController::class, 'offerStatus'])->whereNumber('offer')->name('offers.status');
        Route::get('offers/{offer}/attachment', [OffersController::class, 'attachment'])->whereNumber('offer')->name('offers.attachment');
        Route::resource('offers', OffersController::class)->only(['index', 'create', 'show', 'edit']);

        Route::get('contracts/{contract}/download', [ContractsController::class, 'download'])->whereNumber('contract')->name('contracts.download');
        Route::get('contracts/{contract}/preview', [ContractsController::class, 'preview'])->whereNumber('contract')->name('contracts.preview');
        Route::resource('contracts', ContractsController::class)->only(['index', 'create', 'show', 'edit']);

        // HR: salaries, leaves, shifts (registered before the employees resource)
        Route::get('employees/salaries', [EmployeesController::class, 'salaries'])->name('employees.salaries');
        Route::get('employees/salaries/{salary}/edit', [EmployeesController::class, 'editSalary'])->whereNumber('salary')->name('salaries.edit');
        Route::get('employees/leaves', [EmployeesController::class, 'leaves'])->name('employees.leaves');
        Route::get('employees/leaves/create', [EmployeesController::class, 'createLeave'])->name('leaves.create');
        Route::get('employees/leave-balances', [EmployeesController::class, 'leaveBalances'])->name('leave-balances.manage');
        Route::get('employees/shifts', [EmployeesController::class, 'shifts'])->name('shifts.manage');

        // Attendance
        Route::get('attendance', [EmployeesController::class, 'attendanceCheck'])->name('attendance.check');
        Route::get('attendance/manage', [EmployeesController::class, 'attendanceManage'])->name('attendance.manage');
        Route::get('attendance/{attendance}/edit', [EmployeesController::class, 'editAttendance'])->whereNumber('attendance')->name('attendance.attendanceedit');

        Route::resource('employees', EmployeesController::class)->only(['index', 'create', 'show', 'edit']);

        // Notifications & exports
        Route::get('notifications', [NotificationsController::class, 'index'])->name('notifications.index');
        Route::get('exports/{file}', [NotificationsController::class, 'download'])
            ->middleware('signed')->where('file', '[A-Za-z0-9_\-\.]+')->name('exports.download');

        // Dashboard
        Route::get('dashbord', [dashbordController::class, 'index'])->name('dashbord.index');
    }
);
