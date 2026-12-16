<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;

it('registers every control panel module service provider', function (): void {
    $files = glob(base_path('modules/control-panel-*/src/*ServiceProvider.php')) ?: [];
    sort($files);

    expect($files)->not->toBeEmpty();

    $registered = 0;

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/(?:final\s+)?class\s+(\w+)/', $contents, $classMatch)) {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$classMatch[1];

        if (! class_exists($fqcn) || ! is_subclass_of($fqcn, ServiceProvider::class)) {
            continue;
        }

        $provider = app()->register($fqcn);
        $registered++;

        expect($provider)->toBeInstanceOf($fqcn);
    }

    expect($registered)->toBeGreaterThanOrEqual(60);
});
