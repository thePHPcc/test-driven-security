<?php declare(strict_types=1);
namespace App\Tests\Functional;

use App\Controller\AdminController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for AdminController — tests CWE-78 via HTTP.
 */
#[CoversClass(AdminController::class)]
class AdminControllerTest extends WebTestCase
{
    #[Test]
    public function tools_page_loads(): void
    {
        $client = self::createClient();
        $client->request('GET', '/admin/tools');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Admin Tools');
    }

    #[Test]
    public function dns_lookup_with_command_injection_should_not_execute(): void
    {
        $client = self::createClient();
        $client->request('POST', '/admin/tools/dns', [
            'domain' => 'example.com; echo INJECTED',
        ]);

        self::assertResponseIsSuccessful();

        // The output should not contain "INJECTED" — only DNS lookup results.
        // FAILS: shell_exec() runs the injected command.
        $this->assertStringNotContainsString(
            'INJECTED',
            $client->getResponse()->getContent(),
            'Command injection via DNS lookup should not execute',
        );
    }
}
