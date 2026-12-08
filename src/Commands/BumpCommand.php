<?php

namespace Redot\Updater\Commands;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;

class BumpCommand extends BaseCommand
{
    /**
     * The console command signature.
     */
    protected $signature = '
        redot:bump
        {--commit= : Bump to a specific commit hash}
        {--stable : Bump to the latest stable release}
        {--beta : Bump to the latest beta release}
    ';

    /**
     * The console command description.
     */
    protected $description = 'Bump this project to the latest redot dashboard version or a specific commit';

    /**
     * Handle the command.
     */
    public function handle(): int
    {
        if ($this->option('stable') && $this->option('beta')) {
            error('The --stable and --beta options cannot be used together.');

            return 1;
        }

        $branch = match (true) {
            (bool) $this->option('beta') => static::$betaBranch,
            (bool) $this->option('stable') => static::$stableBranch,
            default => $this->version['branch'] ?? static::$stableBranch,
        };

        if (! spin(fn () => $this->fetchRepository(), 'Fetching ' . static::$repository . '...')) {
            return 1;
        }

        $commit = $this->resolveCommit($this->option('commit') ?? $branch);

        if ($commit === null) {
            error('The requested commit could not be found.');

            return 1;
        }

        $this->saveVersion($branch, $commit);

        info("Project bumped to $commit ($branch).");

        return 0;
    }
}
