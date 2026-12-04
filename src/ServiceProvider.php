<?php

namespace ThomasVantuycom\StatamicBrevo;

use Brevo\Brevo;
use GuzzleHttp\Client;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    public function register()
    {
        $this
            ->registerBrevoClient();
    }

    protected function registerBrevoClient()
    {
        $this->app->singleton(Brevo::class, function () {
            return new Brevo(
                apiKey: config('statamic.brevo.key'),
                options: [
                    'client' => new Client,
                ]
            );
        });

        return $this;
    }

    public function bootAddon()
    {
        $this
            ->bootConfig();
    }

    protected function bootConfig()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/brevo.php', 'statamic.brevo');

        $this->publishes([
            __DIR__.'/../config/brevo.php' => config_path('statamic/brevo.php'),
        ], 'brevo-config');

        return $this;
    }
}
