<?php declare(strict_types=1);
namespace App\Controller;

use App\Service\DnsLookupService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/tools', name: 'admin_tools', methods: ['GET'])]
    public function tools(): Response
    {
        return $this->render('admin/tools.html.twig');
    }

    #[Route('/tools/dns', name: 'admin_dns_lookup', methods: ['POST'])]
    public function dnsLookup(Request $request, DnsLookupService $dns): Response
    {
        $domain = $request->request->getString('domain');
        $output = $dns->lookup($domain);

        return $this->render('admin/tools.html.twig', [
            'domain' => $domain,
            'output' => $output,
        ]);
    }
}
