<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use SimpleRoute\Api;
use SimpleRoute\Autocomplete;
use SimpleRoute\Cache;
use SimpleRoute\Config;
use SimpleRoute\Cors;
use SimpleRoute\Geocoder;
use SimpleRoute\HttpClient;
use SimpleRoute\RateLimiter;
use SimpleRoute\RouteInspector;
use SimpleRoute\Router;
use SimpleRoute\TollCalculator;

$config = new Config();
Cors::apply($config);

$storage = dirname(__DIR__) . '/storage/cache';
$cache = new Cache($storage);
$limiter = new RateLimiter($storage);
$http = new HttpClient($config);
$geocoder = new Geocoder($config, $http, $cache, $limiter);
$router = new Router($config, $http, $cache);
$tolls = new TollCalculator($config, $http, $cache);
$inspector = new RouteInspector();
$api = new Api($config, $geocoder, $router, $tolls, $inspector, $limiter);
$api->enforceRateLimit();
