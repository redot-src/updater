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
        {--branch= : Follow another scaffold branch}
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
        $branch = $this->option('branch') ?? $this->version['branch'] ?? static::$defaultBranch;

        if (! spin(fn () => $this->fetchRepository(), 'Fetching ' . static::$repository . '...')) {
            return 1;
        }

        if ($this->resolveCommit("refs/heads/$branch") === null) {
            error("The branch $branch could not be found.");

            return 1;
        }

        $target = $this->option('commit') ?? $branch;
        $commit = $this->resolveCommit($target);

        if ($commit === null) {
            error("The commit $target could not be found.");

            return 1;
        }

        $this->saveVersion($branch, $commit);

        info("Project bumped to $commit ($branch).");

        return 0;
    }
}
