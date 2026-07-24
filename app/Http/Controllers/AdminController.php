<?php declare(strict_types=1);
namespace App\Http\Controllers;

use App\Services\DnsLookupService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function tools(): View
    {
        return view('admin.tools');
    }

    public function dnsLookup(Request $request, DnsLookupService $dns): View
    {
        $domain = $request->string('domain')->toString();
        $output = $dns->lookup($domain);

        return view('admin.tools', [
            'domain' => $domain,
            'output' => $output,
        ]);
    }
}
