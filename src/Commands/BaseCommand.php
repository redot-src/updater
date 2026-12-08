<?php

namespace Redot\Updater\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

use function Laravel\Prompts\error;

abstract class BaseCommand extends Command
{
    /**
     * The GitHub repository of the dashboard scaffold.
     */
    public static string $repository = 'redot-src/dashboard';

    /**
     * The branch holding stable releases.
     */
    public static string $stableBranch = 'master';

    /**
     * The branch holding beta releases.
     */
    public static string $betaBranch = 'dev';

    /**
     * The base path for the updater files.
     */
    protected string $basePath;

    /**
     * The scaffold version this project is based on: its branch and commit.
     *
     * @var array{branch:string,commit:string}|null
     */
    protected ?array $version = null;

    /**
     * Create a new command instance.
     */
    public function __construct()
    {
        parent::__construct();

        $this->basePath = base_path('.redot');

        $this->loadVersion();
    }

    /**
     * Load the recorded scaffold version.
     */
    protected function loadVersion(): void
    {
        $file = $this->basePath . '/version.json';

        if (File::exists($file)) {
            $this->version = json_decode(File::get($file), true);
        }
    }

    /**
     * Record the scaffold version. The file is meant to be committed with the
     * project so the version travels with the codebase.
     */
    protected function saveVersion(string $branch, string $commit): void
    {
        $this->version = ['branch' => $branch, 'commit' => $commit];

        File::ensureDirectoryExists($this->basePath);
        File::put($this->basePath . '/version.json', json_encode($this->version, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    /**
     * Fetch the scaffold branches into a local bare repository cache. git
     * authenticates with the user's own credentials (credential helper or SSH),
     * which is what grants access to the private scaffold repository.
     */
    protected function fetchRepository(): bool
    {
        if (! File::isDirectory($this->repositoryPath())) {
            File::ensureDirectoryExists($this->repositoryPath());
            $this->git(['init', '--bare', '--quiet']);
        }

        $result = $this->git([
            'fetch', '--quiet', '--prune', '--no-tags',
            'https://github.com/' . static::$repository . '.git',
            '+refs/heads/*:refs/heads/*',
        ]);

        if ($result->failed()) {
            error('Could not fetch ' . static::$repository . '. Make sure your git credentials can access it.');
            $this->line(trim($result->errorOutput()));

            return false;
        }

        return true;
    }

    /**
     * Resolve a branch name or a (possibly abbreviated) commit hash to a full
     * commit hash in the fetched repository.
     */
    protected function resolveCommit(string $ref): ?string
    {
        $result = $this->git(['rev-parse', '--verify', '--quiet', $ref . '^{commit}']);

        return $result->successful() ? trim($result->output()) : null;
    }

    /**
     * Run a git command against the repository cache, never prompting for
     * credentials so a missing login fails instead of hanging.
     *
     * @param  array<int,string>  $arguments
     */
    protected function git(array $arguments): ProcessResult
    {
        return Process::path($this->repositoryPath())
            ->env(['GIT_TERMINAL_PROMPT' => '0'])
            ->forever()
            ->run(['git', ...$arguments]);
    }

    /**
     * The path of the local bare repository cache.
     */
    protected function repositoryPath(): string
    {
        return $this->basePath . '/cache/repository.git';
    }

    /**
     * Print a line with a Pest-style badge label and trailing text.
     */
    protected function badgeLine(string $bg, string $label, string $text, int $padding = 10): void
    {
        $fg = match ($bg) {
            'blue', 'bright-blue', 'magenta', 'bright-magenta', 'gray', 'bright-black', 'black' => 'white',
            'red', 'bright-red' => 'default',
            default => 'black',
        };

        $this->line(sprintf(
            '<fg=%s;bg=%s;options=bold>%s</><fg=default> %s</>',
            $fg,
            $bg,
            str_pad(strtoupper($label), $padding, ' ', STR_PAD_BOTH),
            $text,
        ));
    }

    /**
     * Extract the scaffold files at a commit into the destination. git archive
     * honors the scaffold's export-ignore attributes.
     */
    protected function extractCommit(string $commit, string $destination): void
    {
        $zipPath = $destination . '.zip';

        $this->git(['archive', '--format=zip', '-o', $zipPath, $commit])->throw();

        $zip = new ZipArchive;
        $zip->open($zipPath);
        $zip->extractTo($destination);
        $zip->close();
    }

    /**
     * Create a temporary empty file usable as a synthetic merge base.
     */
    protected function emptyTempFile(): string
    {
        $path = $this->basePath . '/tmp/empty-' . uniqid();

        File::ensureDirectoryExists(dirname($path));
        File::put($path, '');

        return $path;
    }
}
