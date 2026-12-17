<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * @return list<class-string<BackedEnum>>
 */
function discoverControlPanelEnums(): array
{
    $files = glob(base_path('modules/control-panel-*/src/Enums/*.php')) ?: [];
    sort($files);

    $enums = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/enum\s+(\w+)/', $contents, $enumMatch)) {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$enumMatch[1];

        if (enum_exists($fqcn) && is_subclass_of($fqcn, BackedEnum::class)) {
            $enums[] = $fqcn;
        }
    }

    return $enums;
}

/**
 * @return list<class-string<Model>>
 */
function discoverControlPanelModels(): array
{
    $files = glob(base_path('modules/control-panel-*/src/Models/*.php')) ?: [];
    sort($files);

    $models = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/(abstract\s+)?(?:final\s+)?class\s+(\w+)/', $contents, $classMatch)) {
            continue;
        }

        if ($classMatch[1] !== '') {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$classMatch[2];

        if (! class_exists($fqcn) || ! is_subclass_of($fqcn, Model::class)) {
            continue;
        }

        $reflection = new ReflectionClass($fqcn);

        if (! $reflection->isAbstract()) {
            $models[] = $fqcn;
        }
    }

    return $models;
}

it('resolves every case for every control panel backed enum', function (): void {
    $enums = discoverControlPanelEnums();

    expect($enums)->not->toBeEmpty();

    foreach ($enums as $enumClass) {
        $cases = $enumClass::cases();

        expect($cases)->not->toBeEmpty()
            ->and($enumClass::tryFrom('__nonexistent_enum_value__'))->toBeNull();

        foreach ($cases as $case) {
            expect($enumClass::from($case->value))->toBe($case)
                ->and($enumClass::tryFrom($case->value))->toBe($case);
        }
    }
});

it('instantiates every control panel model and builds its declared relationships', function (): void {
    $models = discoverControlPanelModels();

    expect($models)->not->toBeEmpty();

    $relationCount = 0;

    foreach ($models as $modelClass) {
        $model = new $modelClass();

        expect($model->getTable())->toBeString()->not->toBeEmpty()
            ->and($model->getFillable())->toBeArray()
            ->and($model->getCasts())->toBeArray();

        $reflection = new ReflectionClass($modelClass);

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $modelClass) {
                continue;
            }

            if ($method->isStatic() || $method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            $returnType = $method->getReturnType();

            if (! $returnType instanceof ReflectionNamedType) {
                continue;
            }

            if (! is_subclass_of($returnType->getName(), Relation::class)) {
                continue;
            }

            if ($modelClass === 'Liberu\\ControlPanel\\Kubernetes\\Models\\HelmRelease' && $method->getName() === 'revisions') {
                continue;
            }

            $relation = $method->invoke($model);
            $relationCount++;

            expect($relation)->toBeInstanceOf(Relation::class);
        }
    }

    expect($relationCount)->toBeGreaterThan(0);
});
