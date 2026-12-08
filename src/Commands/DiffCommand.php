<?php

namespace Redot\Updater\Commands;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;

class DiffCommand extends BaseCommand
{
    /**
     * The console command name.
     */
    protected $name = 'redot:diff';

    /**
     * The console command description.
     */
    protected $description = 'Get the diff between the local codebase and the latest redot dashboard version';

    /**
     * Handle the command
     */
    public function handle()
    {
        if ($this->version === null) {
            error('This project has no recorded scaffold version. Run `php artisan redot:bump --commit=<hash>` first.');

            return 1;
        }

        info('Open the following URL to see the diff:');
        info(sprintf('https://github.com/%s/compare/%s...%s', static::$repository, $this->version['commit'], $this->version['branch']));
    }
}
