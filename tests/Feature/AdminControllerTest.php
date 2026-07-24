<?php declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Services\DnsLookupService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use Tests\TestCase;

/**
 * HTTP-level tests for AdminController — exercises CWE-78 via the DNS lookup tool.
 */
#[CoversClass(AdminController::class)]
#[UsesClass(DnsLookupService::class)]
class AdminControllerTest extends TestCase
{
    #[Test]
    public function tools_page_loads(): void
    {
        $response = $this->get('/admin/tools');

        $response->assertOk();
        $response->assertSee('Admin Tools');
    }

    #[Test]
    public function dns_lookup_with_command_injection_should_not_execute(): void
    {
        // The empty "" is stripped by the shell only if the command runs, so a
        // contiguous "INJECTED" in the response proves the injected echo executed.
        $response = $this->post('/admin/tools/dns', [
            'domain' => 'example.com; echo INJ""ECTED',
        ]);

        $response->assertOk();

        // The output should contain only DNS lookup results, never "INJECTED".
        // FAILS: shell_exec() runs the injected command.
        $this->assertStringNotContainsString(
            'INJECTED',
            (string) $response->getContent(),
            'Command injection via DNS lookup should not execute',
        );
    }
}
