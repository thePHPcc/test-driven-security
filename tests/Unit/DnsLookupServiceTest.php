<?php declare(strict_types=1);
namespace Tests\Unit;

use App\Services\DnsLookupService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the DnsLookupService properly sanitizes input (CWE-78).
 *
 * These tests FAIL because the service passes user input directly to shell_exec()
 * without using escapeshellarg().
 */
#[CoversClass(DnsLookupService::class)]
class DnsLookupServiceTest extends TestCase
{
    private DnsLookupService $service;

    protected function setUp(): void
    {
        $this->service = new DnsLookupService;
    }

    #[Test]
    public function semicolon_injection_should_not_execute_additional_commands(): void
    {
        // The empty "" is stripped by the shell only if the string is executed,
        // so a contiguous "INJECTED" in the output proves the echo command ran.
        // If the input is treated as a single (invalid) domain, "host" echoes it
        // back verbatim as INJ""ECTED and the marker never appears.
        $output = $this->service->lookup('example.com; echo INJ""ECTED');

        // FAILS: shell_exec() executes "host example.com; echo INJ""ECTED",
        // which runs both commands and "INJECTED" appears in the output.
        $this->assertStringNotContainsString(
            'INJECTED',
            $output,
            'Semicolon-based command injection should not execute',
        );
    }

    #[Test]
    public function command_substitution_should_not_be_interpreted(): void
    {
        $output = $this->service->lookup('$(echo INJ""ECTED)');

        // FAILS: shell_exec() interprets $() as command substitution.
        $this->assertStringNotContainsString(
            'INJECTED',
            $output,
            'Command substitution should not be interpreted',
        );
    }

    #[Test]
    public function pipe_injection_should_not_execute(): void
    {
        $output = $this->service->lookup('example.com | echo INJ""ECTED');

        // FAILS: The pipe causes the shell to execute "echo INJ""ECTED".
        $this->assertStringNotContainsString(
            'INJECTED',
            $output,
            'Pipe-based command injection should not execute',
        );
    }
}
