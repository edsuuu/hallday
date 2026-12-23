<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/hoje')->name('home');

Route::middleware('auth')->group(function (): void {
    Route::view('hoje', 'today')->name('today');
    Route::view('calendario', 'calendar')->name('calendar');
    Route::view('financeiro', 'finance')->name('finance');
    Route::view('tarefas', 'tasks')->name('tasks');
    Route::view('clientes', 'customers')->name('customers');

    Route::prefix('festas')->name('parties.')->group(function (): void {
        Route::view('/', 'parties.index')->name('index');
        Route::view('nova', 'parties.create')->name('create');
        Route::view('{party}', 'parties.show')->whereNumber('party')->name('show');
        Route::view('{party}/orcamento/imprimir', 'parties.print-quote')->whereNumber('party')->name('print-quote');
        Route::view('{party}/contrato/imprimir', 'parties.print-contract')->whereNumber('party')->name('print-contract');
    });

    Route::prefix('configuracoes')->name('settings.')->middleware('can:manage-settings')->group(function (): void {
        Route::view('espacos', 'settings.spaces')->name('spaces');
        Route::view('pacotes', 'settings.packages')->name('packages');
        Route::view('contrato', 'settings.contract-template')->name('contract');
        Route::view('tarefas', 'settings.task-templates')->name('tasks');
        Route::view('usuarios', 'settings.users')->name('users');
    });

    Route::prefix('conta')->group(function (): void {
        Route::view('perfil', 'settings.profile')->name('profile.edit');
        Route::view('aparencia', 'settings.appearance')->name('appearance.edit');
        Route::view('seguranca', 'settings.security')->middleware('password.confirm')->name('security.edit');
    });
});
