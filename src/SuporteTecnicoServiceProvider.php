<?php

namespace DynamikaSolucoesWeb\SuporteTecnico;

use DynamikaSolucoesWeb\SuporteTecnico\Http\DefinirContexto;
use DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\SuporteController;
use DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController as Telas;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SuporteTecnicoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/suporte-tecnico.php', 'suporte-tecnico');

        $this->app->bindIf(Credenciais::class, fn () => new Credenciais(
            (string) config('suporte-tecnico.api.url'),
            (string) config('suporte-tecnico.api.login'),
            (string) config('suporte-tecnico.api.senha'),
        ));
    }

    public function boot(): void
    {
        Route::macro('suporteTecnico', function (string $prefixo = 'suporte', ?string $contexto = null) {
            Route::prefix($prefixo)->name('suporte.')->middleware(DefinirContexto::class . ($contexto ? ':' . $contexto : ''))
                ->controller(SuporteController::class)->group(function () {
                    Route::get('/', 'inicio')->name('inicio');
                    Route::get('formulario', 'formulario')->name('formulario');
                    Route::get('chamados', 'chamados')->name('chamados');
                    Route::post('chamados', 'abrir')->middleware('throttle:10,1')->name('abrir');
                    Route::get('chamados/{id}', 'chamado')->whereNumber('id')->name('chamado');
                    Route::post('chamados/{id}/mensagens', 'responder')->whereNumber('id')->middleware('throttle:30,1')->name('responder');
                    Route::get('avisos', 'avisos')->name('avisos');
                    Route::get('manuais', 'manuais')->name('manuais');
                    Route::get('video-aulas', 'videoAulas')->name('video-aulas');
                    Route::get('contadores', 'contadores')->name('contadores');
                    Route::get('produtos', 'produtos')->name('produtos');
                });
        });

        Route::macro('suporteTecnicoTelas', function (string $prefixo = 'suporte', ?string $contexto = null) {
            Route::prefix($prefixo)->name('suporte.')->middleware(DefinirContexto::class . ($contexto ? ':' . $contexto : ''))
                ->controller(Telas::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('chamados', 'chamados')->name('chamados.index');
                    Route::get('chamados/novo', 'create')->name('chamados.create');
                    Route::post('chamados', 'store')->middleware('throttle:10,1')->name('chamados.store');
                    Route::get('chamados/{id}', 'show')->whereNumber('id')->name('chamados.show');
                    Route::post('chamados/{id}/mensagens', 'responder')->whereNumber('id')->middleware('throttle:30,1')->name('chamados.responder');
                    Route::get('avisos', 'avisos')->name('avisos.index');
                    Route::get('manuais', 'manuais')->name('manuais.index');
                    Route::get('video-aulas', 'videoAulas')->name('video-aulas.index');
                });
        });

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'suporte-tecnico');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../config/suporte-tecnico.php' => config_path('suporte-tecnico.php')], 'suporte-tecnico-config');
            $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/suporte-tecnico')], 'suporte-tecnico-views');
            $this->publishes([__DIR__ . '/../resources/js' => resource_path('js/vendor/suporte-tecnico')], 'suporte-tecnico-js');
        }
    }
}
