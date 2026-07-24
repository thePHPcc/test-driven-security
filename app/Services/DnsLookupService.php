<?php declare(strict_types=1);
namespace App\Services;

use function shell_exec;

class DnsLookupService
{
    /**
     * Perform a DNS lookup for the given domain.
     *
     * VULNERABLE: Passes user input directly to shell_exec() (CWE-78).
     */
    public function lookup(string $domain): string
    {
        // VULNERABLE: No input sanitization — allows command injection
        return (string) shell_exec("host {$domain}");
    }
}
