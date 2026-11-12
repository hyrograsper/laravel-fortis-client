<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Symfony\Component\Finder\Finder;

arch()->preset()->php();

arch()->preset()->security();

arch('the client stays free of Lunar and UI frameworks')
    ->expect('Hyrograsper\Fortis')
    ->not->toUse(['Lunar', 'Livewire', 'Filament', 'Inertia']);

/*
 * Pest Arch only sees dependencies it can autoload, and none of these packages is
 * installed here, so the rule above cannot fail on its own. This scan reads the
 * name tokens of every source file, which also catches inline fully qualified names.
 */
it('names no Lunar or UI framework class anywhere in src', function (): void {
    $forbidden = '/^\\\\?(Lunar|Livewire|Filament|Inertia)\\\\/i';
    $offenders = [];

    foreach (Finder::create()->files()->in(dirname(__DIR__, 2).'/src')->name('*.php') as $file) {
        foreach (PhpToken::tokenize($file->getContents()) as $token) {
            if (! $token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                continue;
            }

            if (preg_match($forbidden, $token->text) === 1) {
                $offenders[] = "{$file->getRelativePathname()}: {$token->text}";
            }
        }
    }

    expect($offenders)->toBe([]);
});

arch('actions are final readonly classes')
    ->expect('Hyrograsper\Fortis\Actions')
    ->classes()
    ->toBeFinal()
    ->toBeReadonly();

arch('actions expose handle as their only public method')
    ->expect('Hyrograsper\Fortis\Actions')
    ->not->toHavePublicMethodsBesides(['__construct', 'handle']);

arch('actions read no ambient state')
    ->expect('Hyrograsper\Fortis\Actions')
    ->not->toUse([
        'app',
        'auth',
        'config',
        'env',
        'now',
        'request',
        'resolve',
        'session',
        'today',
        'Illuminate\Support\Facades',
        Carbon::class,
        \Carbon\Carbon::class,
    ]);

arch('env is only read in config files')
    ->expect('env')
    ->not->toBeUsed();

arch('classes are final')
    ->expect('Hyrograsper\Fortis')
    ->classes()
    ->toBeFinal();

arch('exceptions extend a standard exception type')
    ->expect('Hyrograsper\Fortis\Exceptions')
    ->classes()
    ->toExtend(Exception::class);

it('declares no static properties anywhere in src', function (): void {
    $files = Finder::create()->files()->in(dirname(__DIR__, 2).'/src')->name('*.php');

    $offenders = [];

    foreach ($files as $file) {
        $class = 'Hyrograsper\\Fortis\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        if (! class_exists($class) && ! enum_exists($class)) {
            continue;
        }

        foreach (new ReflectionClass($class)->getProperties(ReflectionProperty::IS_STATIC) as $property) {
            if ($property->getDeclaringClass()->getName() === $class) {
                $offenders[] = "{$class}::\${$property->getName()}";
            }
        }
    }

    expect($files->count())->toBeGreaterThan(10)
        ->and($offenders)->toBe([]);
});
