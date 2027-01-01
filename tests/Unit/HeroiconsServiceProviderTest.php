<?php

use Illuminate\Support\Facades\{Blade, File, View};
use Illuminate\Support\{ServiceProvider, Str};
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\{Factory, FileViewFinder};
use WireUi\Heroicons\HeroiconsServiceProvider;

it('should register the views path', function () {
    /** @var Factory $view */
    $view = View::getFacadeRoot();

    /** @var FileViewFinder $finder */
    $finder = $view->getFinder();
    expect($finder->getHints())->toHaveKey('heroicons');
    expect($finder->getHints()['heroicons'][0])->toContain('src/views');
});

it('should merge the wireui.heroicons config', function () {
    expect(config('wireui.heroicons'))->toHaveKeys([
        'variant',
        'alias',
    ]);
});

it('should add the publish groups', function () {
    $publishGroups = ServiceProvider::$publishGroups;

    expect($publishGroups)->toHaveKeys([
        'wireui.heroicons.config',
        'wireui.heroicons.views',
    ]);

    expect($publishGroups['wireui.heroicons.config'])->toBeArray()->toHaveCount(1);
    expect($publishGroups['wireui.heroicons.views'])->toBeArray()->toHaveCount(1);

    expect(array_key_first($publishGroups['wireui.heroicons.config']))->toBeFile();
    expect(array_key_first($publishGroups['wireui.heroicons.views']))->toBeDirectory();

    expect(array_values($publishGroups['wireui.heroicons.config'])[0])->toEndWith('config/wireui/heroicons.php');
    expect(array_values($publishGroups['wireui.heroicons.views'])[0])->toEndWith('resources/views/vendor/heroicons');
});

it('should use the icons of the application', function () {
    $directory = sys_get_temp_dir() . '/heroicons-' . getmypid();
    $published = Str::after(array_values(ServiceProvider::$publishGroups['wireui.heroicons.views'])[0], resource_path('views'));

    File::ensureDirectoryExists("{$directory}{$published}/components/outline");
    File::put("{$directory}{$published}/components/outline/telescope.blade.php", '<svg>telescope</svg>');

    config()->set('view.paths', [$directory]);
    (new HeroiconsServiceProvider(app()))->boot();

    $html = Blade::render('<x-icon name="telescope" />');

    File::deleteDirectory($directory);

    expect($html)->toContain('<svg>telescope</svg>');
});

it('should register the blade components', function () {
    /** @var BladeCompiler $bladeCompiler */
    $bladeCompiler = resolve(BladeCompiler::class);

    expect($bladeCompiler->getClassComponentAliases())->toHaveKey('icon');
});
