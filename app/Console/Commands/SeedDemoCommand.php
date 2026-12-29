<?php

namespace App\Console\Commands;

use App\Console\Commands\Demo\SeedsCatalog;
use App\Console\Commands\Demo\SeedsDemoMedia;
use App\Console\Commands\Demo\SeedsMarketplace;
use App\Console\Commands\Demo\SeedsPublicSite;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class SeedDemoCommand extends Command
{
    use ConfirmableTrait;
    use SeedsCatalog;
    use SeedsDemoMedia;
    use SeedsMarketplace;
    use SeedsPublicSite;

    protected $signature = 'demo:seed
        {--fresh : Drop all tables before seeding}
        {--force : Run without confirmation in production}';

    protected $description = 'Migrate and seed the complete demo site: content, LMS data and images';

    public function handle(): int
    {
        // Demo accounts, including a super admin, share a public password.
        if (! $this->confirmToProceed('Demo accounts with the password "password" will be created.')) {
            return self::FAILURE;
        }

        if ($this->call($this->option('fresh') ? 'migrate:fresh' : 'migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if ($this->call('db:seed', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->components->task('Public site', fn () => $this->seedPublicSite());
        $this->components->task('Marketplace', fn () => $this->seedMarketplace());
        $this->components->task('Images', fn () => $this->seedDemoMedia());

        if (! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        return self::SUCCESS;
    }
}
