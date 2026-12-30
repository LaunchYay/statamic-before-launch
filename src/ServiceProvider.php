<?php

namespace LaunchYay\BeforeLaunch;

use Statamic\Facades\Utility;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Statamic;

class ServiceProvider extends AddonServiceProvider
{
    protected $commands = [Command::class];

    protected $viewNamespace = 'before-launch';

    public function bootAddon()
    {
        $view = version_compare(Statamic::version(), '6.0.0-alpha', '>=') ? 'page' : 'page-v5';

        Utility::extend(fn () => Utility::register('before_launch')
            ->title('Before You Launch')
            ->icon('checkmark')
            ->description('Filler text, links to pages that are not there, forms that reach nobody.')
            ->view('before-launch::'.$view, fn () => ['found' => app(Checks::class)->run()]));
    }
}
