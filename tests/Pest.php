<?php

declare(strict_types=1);

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Tobyz\JsonApiServer\JsonApi;
use Waterhole\Providers\RouteServiceProvider;
use Waterhole\Providers\SearchServiceProvider;

function jsonApi($method, $uri, array $data = [], array $headers = [])
{
    return test()->json($method, $uri, $data, array_merge([
        'Content-Type' => JsonApi::MEDIA_TYPE,
        'Accept' => JsonApi::MEDIA_TYPE,
    ], $headers));
}

function extend(callable $callback): void
{
    $class = (new ReflectionFunction($callback))->getParameters()[0]->getType()->getName();

    app()->extend($class, function ($instance) use ($callback) {
        return $callback($instance) ?: $instance;
    });
}

function configureSearchEngine(?string $engine): void
{
    config()->set('waterhole.system.search_engine', $engine);

    app()->register(SearchServiceProvider::class, true);

    Route::setRoutes(new RouteCollection());
    app()->register(RouteServiceProvider::class, true);
}

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Browser');
