<?php

namespace App\Console\Commands;

use App\Models\Website;
use App\Services\DomainVerificationService;
use Illuminate\Console\Command;

class WebsitesVerifyDomains extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'websites:verify-domains
                            {--all : Re-verify all websites with custom domains, including already verified ones}
                            {--domain= : Verify a specific custom domain}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periodically verify DNS TXT ownership challenge records for custom domains';

    /**
     * Execute the console command.
     */
    public function handle(DomainVerificationService $domainService): int
    {
        $specificDomain = $this->option('domain');
        $checkAll = $this->option('all');

        $query = Website::whereNotNull('custom_domain');

        if ($specificDomain) {
            $query->where('custom_domain', $specificDomain);
        } elseif (!$checkAll) {
            $query->whereIn('custom_domain_status', [
                Website::DOMAIN_STATUS_PENDING,
                Website::DOMAIN_STATUS_FAILED,
            ]);
        }

        $websites = $query->get();

        if ($websites->isEmpty()) {
            $this->info('No websites with pending custom domain verification found.');
            return 0;
        }

        $this->info("Found {$websites->count()} custom domain(s) to verify...");

        $verifiedCount = 0;
        $failedCount   = 0;

        $rows = [];

        foreach ($websites as $website) {
            $result = $domainService->verifyDomain($website);

            if ($result['success']) {
                $verifiedCount++;
                $statusDisplay = '<fg=green>VERIFIED</>';
            } else {
                $failedCount++;
                $statusDisplay = '<fg=yellow>PENDING / FAILED</>';
            }

            $rows[] = [
                $website->id,
                $website->name,
                $website->custom_domain,
                $website->challenge_host,
                $statusDisplay,
            ];
        }

        $this->table(
            ['ID', 'Website', 'Custom Domain', 'Challenge Host', 'Status'],
            $rows
        );

        $this->newLine();
        $this->info("Completed domain verification: {$verifiedCount} verified, {$failedCount} pending/failed.");

        return 0;
    }
}
