<?php

declare(strict_types=1);

namespace Boreal\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/** Registrado pelo Laravel através de `extra.laravel.providers` do composer.json. */
final class BorealServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Com config:cache, o arquivo já traz a configuração mesclada: o mergeConfigFrom pula este arquivo, e está certo.
        $this->mergeConfigFrom(__DIR__ . '/../../config/boreal.php', 'boreal');

        $this->app->singleton(Boreal::class, static function (Application $app): Boreal {
            $config = $app->make(Repository::class);
            $ambiente = $config->get('boreal.ambiente', 'producao');
            $token = $config->get('boreal.token_conta');

            return new Boreal(
                is_string($ambiente) ? $ambiente : 'producao',
                is_string($token) ? $token : null,
                $app->make(Factory::class),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([__DIR__ . '/../../config/boreal.php' => config_path('boreal.php')], 'boreal-config');
        $this->app->make(Router::class)->aliasMiddleware('boreal.webhook', ConferirWebhook::class);
    }
}
