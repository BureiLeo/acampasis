<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CampController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FinanceReportController;
use App\Http\Controllers\QuadrantController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RegistrationFormController;
use App\Http\Controllers\RegistrationPaymentController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\ShirtController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureActive;
use App\Models\Registration;
use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing', 'production'])) {
    Route::get('/participar/{camp}/{token}', [RegistrationFormController::class, 'invite'])->where('token', '[a-f0-9]{48}')->name('invite.show');
    Route::post('/participar/{camp}/{token}', [RegistrationFormController::class, 'submit'])->where('token', '[a-f0-9]{48}')->middleware('throttle:20,1')->name('invite.submit');
    Route::middleware('guest')->group(function () {
        Route::get('/entrar', [SessionController::class, 'create'])->name('login');
        Route::post('/entrar', [SessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
        if (app()->environment(['local', 'testing'])) {
            Route::post('/primeiro-acesso', [SessionController::class, 'setup'])->middleware('throttle:5,1')->name('setup');
        }
    });
    Route::middleware(['auth', EnsureActive::class, 'auth.session'])->group(function () {
        Route::post('/sair', [SessionController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/camisetas', [ShirtController::class, 'index'])->can('manage-shirts')->name('shirts.index');
        Route::put('/edicoes/{camp}/camisetas/{registration}', [ShirtController::class, 'update'])->scopeBindings()->can('manage-shirts')->name('shirts.update');
        Route::middleware('can:manage-counts')->name('registrations.')->controller(RegistrationFormController::class)->scopeBindings()->group(function () {
            Route::post('/edicoes/{camp}/convites/{kind}', 'manageInvite')->whereIn('kind', array_keys(Registration::INVITES))->can('manage-invites')->name('invite');
            Route::get('/inscricoes', 'index')->name('index');
            Route::get('/inscricoes/ficha', 'form')->can('create-registration')->name('form');
            Route::post('/inscricoes', 'save')->can('create-registration')->name('store');
            Route::get('/edicoes/{camp}/inscricoes/{registration}', 'edit')->can('edit-registration')->name('edit');
            Route::put('/edicoes/{camp}/inscricoes/{registration}', 'save')->can('edit-registration')->name('update');
        });
        Route::get('/quadrante', [QuadrantController::class, 'index'])->middleware(['can:manage-counts', 'can:manage-quadrant'])->name('quadrant.index');
        Route::put('/edicoes/{camp}/quadrante', [QuadrantController::class, 'update'])->middleware(['can:manage-counts', 'can:manage-quadrant'])->name('quadrant.update');
        Route::get('/historico', [ActivityController::class, 'index'])->can('manage-users')->name('activity.index');
        Route::get('/tarefas', [TaskController::class, 'index'])->name('tasks.index');
        Route::scopeBindings()->prefix('edicoes/{camp}/quadro')->name('tasks.')->controller(TaskController::class)->group(function () {
            Route::post('/', 'save')->can('manage-tasks')->name('create');
            Route::post('/importar', 'copy')->can('manage-tasks')->name('copy');
            Route::put('/{task}', 'save')->name('save');
            Route::post('/{task}/comentarios', 'comment')->name('comment');
            Route::get('/{task}/arquivos/{event}', 'download')->whereNumber('event')->name('download');
        });
        Route::middleware('can:manage-finance')->name('finance.')->group(function () {
            Route::get('/financeiro/equipes', [RegistrationPaymentController::class, 'teams'])->name('teams');
            Route::post('/edicoes/{camp}/pagamentos-equipe', [RegistrationPaymentController::class, 'batch'])->name('teams.batch');
            Route::get('/financeiro/fichas', [RegistrationPaymentController::class, 'index'])->name('fees');
            Route::put('/edicoes/{camp}/valores', [RegistrationPaymentController::class, 'update'])->name('fees.update');
            Route::post('/edicoes/{camp}/fichas/{registration}/pagamentos', [RegistrationPaymentController::class, 'store'])->scopeBindings()->name('fees.store');
            Route::get('/financeiro', [FinanceController::class, 'index'])->name('index');
            Route::get('/financeiro/prestacao', [FinanceReportController::class, 'index'])->name('report');
            Route::get('/financeiro/prestacao.csv', [FinanceReportController::class, 'export'])->name('report.csv');
            Route::scopeBindings()->prefix('edicoes/{camp}/lancamentos/{entry}/comprovantes')->name('receipts.')->group(function () {
                Route::post('/', [ReceiptController::class, 'store'])->name('store');
                Route::get('/{receipt}', [ReceiptController::class, 'download'])->name('download');
            });
            Route::get('/financeiro/orcamento', [BudgetController::class, 'index'])->name('budget');
            Route::get('/financeiro/simulador', [BudgetController::class, 'simulator'])->name('simulator');
            Route::post('/edicoes/{camp}/orcamento', [BudgetController::class, 'store'])->name('budget.store');
            Route::put('/edicoes/{camp}/orcamento/{budgetItem}', [BudgetController::class, 'update'])->scopeBindings()->name('budget.update');
            Route::delete('/edicoes/{camp}/orcamento/{budgetItem}', [BudgetController::class, 'destroy'])->scopeBindings()->name('budget.destroy');
            Route::post('/edicoes/{camp}/transferencias', [FinanceController::class, 'transfer'])->name('transfer');
            Route::get('/financeiro/contas', [BillController::class, 'index'])->name('bills');
            Route::post('/edicoes/{camp}/contas', [BillController::class, 'store'])->name('bills.store');
            Route::post('/edicoes/{camp}/contas/{bill}/baixas', [BillController::class, 'settle'])->scopeBindings()->name('bills.settle');
            Route::patch('/edicoes/{camp}/contas/{bill}/cancelar', [BillController::class, 'cancel'])->scopeBindings()->name('bills.cancel');
            Route::post('/edicoes/{camp}/campanhas', [FinanceController::class, 'campaign'])->name('campaign');
            Route::post('/edicoes/{camp}/doacoes', [FinanceController::class, 'store'])->name('donate');
            Route::patch('/edicoes/{camp}/lancamentos/{entry}/conta', [FinanceController::class, 'assignAccount'])->scopeBindings()->name('assign');
            Route::post('/edicoes/{camp}/lancamentos', [FinanceController::class, 'store'])->name('store');
            Route::patch('/edicoes/{camp}/lancamentos/{entry}/cancelar', [FinanceController::class, 'cancel'])->scopeBindings()->name('cancel');
        });
        Route::put('/edicoes/{camp}/totais', [DashboardController::class, 'counts'])->can('edit-counts')->name('dashboard.counts');
        Route::put('/edicoes/{camp}/financeiro', [DashboardController::class, 'finance'])->can('manage-finance')->name('dashboard.finance');
        Route::post('/edicoes/{camp}/tarefas', [DashboardController::class, 'addTask'])->can('manage-tasks')->name('tasks.store');
        Route::patch('/edicoes/{camp}/tarefas/{task}', [DashboardController::class, 'updateTask'])->scopeBindings()->can('manage-tasks')->name('tasks.update');
        Route::get('/edicoes', [CampController::class, 'index'])->name('camps.index');
        Route::post('/edicoes', [CampController::class, 'store'])->can('create-camp')->name('camps.store');
        Route::middleware('can:create-camp')->prefix('edicoes')->name('camps.')->group(function () {
            Route::get('/arquivadas', [CampController::class, 'archived'])->name('archived');
            Route::get('/{camp}/editar', [CampController::class, 'edit'])->name('edit');
            Route::put('/{camp}', [CampController::class, 'update'])->name('update');
            Route::patch('/{camp}/arquivar', [CampController::class, 'archive'])->name('archive');
            Route::patch('/{camp}/restaurar', [CampController::class, 'restore'])->withTrashed()->name('restore');
        });
        Route::delete('/edicoes/{camp}', [CampController::class, 'destroy'])->can('delete-camp')->name('camps.destroy');
        Route::put('/senha', [SessionController::class, 'password'])->middleware('throttle:5,1')->name('password.update');
        Route::middleware('can:manage-users')->prefix('usuarios')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/novo', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}/editar', [UserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
        });
    });
}
