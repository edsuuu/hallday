<?php

declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\Privatization\Rector\ClassMethod\PrivatizeFinalClassMethodRector;
use RectorLaravel\Rector\FuncCall\SleepFuncToSleepStaticCallRector;
use RectorLaravel\Rector\MethodCall\EloquentOrderByToLatestOrOldestRector;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withImportNames(removeUnusedImports: true)
    ->withCache(cacheDirectory: __DIR__.'/storage/rector', cacheClass: FileCacheStorage::class)
    ->withPhpSets(php84: true)
    ->withSets([
        LaravelSetList::LARAVEL_COLLECTION,
        LaravelSetList::LARAVEL_CODE_QUALITY,
        LaravelSetList::LARAVEL_ELOQUENT_MAGIC_METHOD_TO_QUERY_BUILDER,
        LaravelSetList::LARAVEL_FACADE_ALIASES_TO_FULL_NAMES,
        LaravelSetList::LARAVEL_FACTORIES,
        LaravelSetList::LARAVEL_ARRAY_STR_FUNCTION_TO_STATIC_CALL,
        LaravelSetList::LARAVEL_ARRAYACCESS_TO_METHOD_CALL,
    ])
    ->withSkip([
        EloquentOrderByToLatestOrOldestRector::class,
        // Instalação nova começa vazia: o run() sem corpo do DatabaseSeeder é de propósito.
        RemoveEmptyClassMethodRector::class => [__DIR__.'/database/seeders/DatabaseSeeder.php'],
        // O Livewire chama rules() e validationAttributes() de fora da classe.
        PrivatizeFinalClassMethodRector::class => [__DIR__.'/app/Livewire'],
        SleepFuncToSleepStaticCallRector::class => [__DIR__.'/tests/Concurrency'],
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
    );
