<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use Throwable;

final class PageController extends Controller
{
    public function home(Request $request): Response
    {
        return $this->view('pages/home');
    }

    public function services(Request $request): Response
    {
        return $this->view('pages/services');
    }

    public function about(Request $request): Response
    {
        return $this->view('pages/about');
    }

    public function privacy(Request $request): Response
    {
        return $this->view('pages/privacy', [
            'deployment' => (array) $this->app->config->get('privacy', []),
            'requestTypes' => \CareKar\Repositories\PrivacyRequestRepository::TYPES,
        ]);
    }

    public function terms(Request $request): Response
    {
        return $this->view('pages/terms');
    }

    /**
     * /.well-known/security.txt (RFC 9116): how to report a security vulnerability. Expires is
     * kept a year ahead automatically.
     */
    public function securityTxt(Request $request): Response
    {
        $url = $this->app->config->get('app.url');
        $email = (string) $this->app->config->get('site.legal.security_email', $this->app->config->get('site.business.email'));
        $body = "Contact: mailto:{$email}\n"
            . 'Expires: ' . now()->modify('+1 year')->setTime(0, 0)->format('Y-m-d\\TH:i:s\\Z') . "\n"
            . "Preferred-Languages: en\n"
            . "Canonical: {$url}/.well-known/security.txt\n"
            . "Policy: {$url}/privacy#security\n";

        return Response::text($body)->withHeader('Cache-Control', 'public, max-age=86400');
    }

    /** Maintenance planner: works as a plain GET form, no JavaScript required. */
    public function maintenance(Request $request): Response
    {
        $km = preg_replace('/\D/', '', $request->query('km'));
        $plan = null;
        if ($km !== '' && (int) $km <= 2_000_000) {
            $plan = $this->app->planner()->plan((int) $km);
        }

        return $this->view('pages/maintenance', ['km' => $km, 'plan' => $plan]);
    }

    public function health(Request $request): Response
    {
        $db = 'ok';
        try {
            $this->app->db()->query('SELECT 1')->fetchColumn();
        } catch (Throwable $e) {
            $db = 'error';
            $this->app->logger()->error('Health check: database unavailable', ['error' => $e->getMessage()]);
        }

        return Response::json([
            'status' => $db === 'ok' ? 'ok' : 'degraded',
            'database' => $db,
            'time' => now()->format(DATE_ATOM),
        ], $db === 'ok' ? 200 : 503);
    }

    public function robots(Request $request): Response
    {
        $url = $this->app->config->get('app.url');
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /staff\nDisallow: /account\nDisallow: /api/\n\nSitemap: {$url}/sitemap.xml\n";

        return Response::text($body);
    }

    public function sitemap(Request $request): Response
    {
        $url = $this->app->config->get('app.url');
        $paths = ['/', '/services', '/book', '/maintenance', '/about', '/contact', '/privacy', '/terms'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($paths as $path) {
            $xml .= '  <url><loc>' . htmlspecialchars($url . $path, ENT_XML1) . "</loc></url>\n";
        }

        return Response::text($xml . "</urlset>\n", 'application/xml');
    }
}
