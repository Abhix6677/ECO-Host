<?php

namespace App\Services;

use App\Models\Website;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DomainVerificationService
{
    /**
     * Custom DNS resolver callable for testing and mocking.
     * Signature: function(string $hostname, int $type): array
     */
    protected static $dnsResolver = null;

    /**
     * Set a custom DNS resolver (useful for unit/feature tests).
     */
    public static function setDnsResolver(?callable $resolver): void
    {
        self::$dnsResolver = $resolver;
    }

    /**
     * Normalize domain input string (lowercase, remove protocol, trailing slashes, and paths).
     */
    public function normalizeDomain(string $domain): string
    {
        $domain = trim($domain);

        // Strip protocol if supplied by user (e.g. https://example.com -> example.com)
        $domain = preg_replace('#^https?://#i', '', $domain);

        // Strip any path, query string, or trailing slash
        $parts = explode('/', $domain);
        $domain = strtolower(trim($parts[0]));

        // Strip port if present
        $portParts = explode(':', $domain);
        $domain = $portParts[0];

        return $domain;
    }

    /**
     * Validate the domain format and ensure it is not an internal or reserved domain.
     */
    public function validateDomain(string $domain, ?int $excludeWebsiteId = null): string
    {
        $domain = $this->normalizeDomain($domain);

        if (empty($domain)) {
            throw ValidationException::withMessages([
                'custom_domain' => 'Domain name cannot be empty.',
            ]);
        }

        // Validate FQDN structure (e.g. example.com, my-sub.domain.org)
        $pattern = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i';
        if (!preg_match($pattern, $domain)) {
            throw ValidationException::withMessages([
                'custom_domain' => "The domain '{$domain}' is not a valid fully qualified domain name.",
            ]);
        }

        // Prohibit internal/local reserved domains
        $prohibitedEndings = ['lvh.me', 'ecohost.local', 'localhost', 'local', 'test', 'internal', 'invalid'];
        foreach ($prohibitedEndings as $ending) {
            if ($domain === $ending || str_ends_with($domain, '.' . $ending)) {
                throw ValidationException::withMessages([
                    'custom_domain' => "The domain '{$domain}' is reserved by EcoHost and cannot be connected as a custom domain.",
                ]);
            }
        }

        // Check if another website already has this domain claimed
        $query = Website::where('custom_domain', $domain);
        if ($excludeWebsiteId) {
            $query->where('id', '!=', $excludeWebsiteId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'custom_domain' => "The domain '{$domain}' is already attached to another website in EcoHost.",
            ]);
        }

        return $domain;
    }

    /**
     * Attach a custom domain to a website, generating a verification challenge token.
     */
    public function attachDomain(Website $website, string $rawDomain): Website
    {
        $domain = $this->validateDomain($rawDomain, $website->id);

        $token = bin2hex(random_bytes(16)); // 32-character hexadecimal token

        $website->update([
            'custom_domain'              => $domain,
            'custom_domain_status'       => Website::DOMAIN_STATUS_PENDING,
            'domain_verification_token'  => $token,
            'domain_verified_at'         => null,
            'domain_last_checked_at'     => null,
            'domain_verification_error'  => null,
            'ssl_status'                 => Website::SSL_STATUS_PENDING,
        ]);

        Log::info("DomainVerification: Attached domain '{$domain}' to website #{$website->id} (token: {$token})");

        return $website->fresh();
    }

    /**
     * Remove the custom domain from a website.
     */
    public function removeDomain(Website $website): Website
    {
        $oldDomain = $website->custom_domain;

        $website->update([
            'custom_domain'              => null,
            'custom_domain_status'       => null,
            'domain_verification_token'  => null,
            'domain_verified_at'         => null,
            'domain_last_checked_at'     => null,
            'domain_verification_error'  => null,
            'ssl_status'                 => Website::SSL_STATUS_PENDING,
        ]);

        Log::info("DomainVerification: Detached custom domain '{$oldDomain}' from website #{$website->id}");

        return $website->fresh();
    }

    /**
     * Returns structured DNS records that the user needs to configure.
     */
    public function getExpectedDnsRecords(Website $website): array
    {
        if (!$website->hasCustomDomain()) {
            return [];
        }

        $domain = $website->custom_domain;
        $challengeHost = $website->challenge_host;
        $challengeRecord = $website->challenge_record;

        $ingressTarget = config('services.ecohost.ingress_cname', 'ingress.ecohost.app');
        $ingressIp = config('services.ecohost.ingress_ip', '76.76.21.21');

        $isApex = substr_count($domain, '.') === 1;

        return [
            'verification' => [
                'type'        => 'TXT',
                'name'        => $challengeHost,
                'short_name'  => '_ecohost-challenge',
                'value'       => $challengeRecord,
                'description' => 'Ownership Verification — confirms you own this domain before traffic is accepted',
                'required'    => true,
            ],
            'routing' => [
                'type'        => $isApex ? 'A' : 'CNAME',
                'name'        => $domain,
                'short_name'  => $isApex ? '@' : explode('.', $domain)[0],
                'value'       => $isApex ? $ingressIp : $ingressTarget,
                'description' => $isApex
                    ? 'Root Domain Routing — points your apex domain to the EcoHost Ingress IP'
                    : 'Subdomain Routing — points your subdomain to the EcoHost Ingress CNAME',
                'required'    => true,
            ],
        ];
    }

    /**
     * Verify the DNS challenge for a website.
     */
    public function verifyDomain(Website $website): array
    {
        if (!$website->hasCustomDomain() || empty($website->domain_verification_token)) {
            return [
                'success' => false,
                'error'   => 'No custom domain or verification token found for this website.',
            ];
        }

        $domain = $website->custom_domain;
        $challengeHost = $website->challenge_host;
        $expectedTokenValue = $website->challenge_record;

        Log::info("DomainVerification: Checking DNS TXT for '{$challengeHost}' expecting '{$expectedTokenValue}'");

        $txtRecords = $this->lookupTxtRecords($challengeHost);

        $found = false;
        foreach ($txtRecords as $record) {
            $txtValue = is_array($record) ? ($record['txt'] ?? ($record['entries'][0] ?? '')) : (string) $record;
            if (trim($txtValue) === $expectedTokenValue || str_contains($txtValue, $website->domain_verification_token)) {
                $found = true;
                break;
            }
        }

        $now = now();

        if ($found) {
            $website->update([
                'custom_domain_status'      => Website::DOMAIN_STATUS_VERIFIED,
                'domain_verified_at'        => $now,
                'domain_last_checked_at'    => $now,
                'domain_verification_error' => null,
                'ssl_status'                => Website::SSL_STATUS_ACTIVE,
            ]);

            Log::info("DomainVerification: Successfully verified domain '{$domain}' for website #{$website->id}");

            return [
                'success' => true,
                'status'  => Website::DOMAIN_STATUS_VERIFIED,
                'message' => "Domain '{$domain}' verified successfully! Custom domain routing is now active.",
            ];
        }

        $errorMsg = "DNS TXT record '{$expectedTokenValue}' was not found on host '{$challengeHost}'. Note: DNS changes can take a few minutes to propagate.";

        $website->update([
            'custom_domain_status'      => Website::DOMAIN_STATUS_FAILED,
            'domain_last_checked_at'    => $now,
            'domain_verification_error' => $errorMsg,
        ]);

        Log::warning("DomainVerification: Failed to verify domain '{$domain}' for website #{$website->id}. {$errorMsg}");

        return [
            'success' => false,
            'status'  => Website::DOMAIN_STATUS_FAILED,
            'error'   => $errorMsg,
        ];
    }

    /**
     * Perform DNS TXT lookup using configured resolver or native PHP.
     */
    protected function lookupTxtRecords(string $hostname): array
    {
        if (self::$dnsResolver !== null) {
            return (array) call_user_func(self::$dnsResolver, $hostname, DNS_TXT);
        }

        // Native DNS lookup
        try {
            if (!function_exists('dns_get_record')) {
                return [];
            }
            $records = @dns_get_record($hostname, DNS_TXT);
            return is_array($records) ? $records : [];
        } catch (\Throwable $e) {
            Log::warning("DomainVerification: DNS lookup exception for '{$hostname}': " . $e->getMessage());
            return [];
        }
    }
}
