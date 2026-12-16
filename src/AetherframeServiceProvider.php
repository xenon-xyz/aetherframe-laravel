<?php

declare(strict_types=1);

namespace Aetherframe\Laravel;

use Aetherframe\Sdk\Client;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;

/**
 * Binds the configured `Aetherframe\Sdk\Client`, registers the `aetherframe::embed` component and
 * publishes the configuration under the `aetherframe-config` tag.
 */
final class AetherframeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/aetherframe.php', 'aetherframe');
        $this->app->scoped(Client::class, self::client(...));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'aetherframe');
        $this->publishes(
            [__DIR__ . '/../config/aetherframe.php' => config_path('aetherframe.php')],
            'aetherframe-config',
        );
    }

    private static function client(Application $app): Client
    {
        $config = $app->make(Repository::class);

        return new Client(
            $config->string('aetherframe.public_key'),
            $config->string('aetherframe.secret_key'),
            self::post(...),
        );
    }

    /**
     * Posts the bearer token through laravel's http client, which `Http::fake()` intercepts, with a
     * 3-second connect timeout and a 30-second total timeout, longer than the api's own provider
     * fetch, and without following redirects. The client resolves at send time, so the transport
     * holds no reference to the container or its configuration.
     */
    private static function post(#[SensitiveParameter] string $token): ResponseInterface
    {
        return Http::withToken($token)
            ->acceptJson()
            ->withoutRedirecting()
            ->connectTimeout(3)
            ->timeout(30)
            ->send('POST', Client::ENDPOINT)
            ->toPsrResponse();
    }
}
