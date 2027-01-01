<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves lean JSON responses ({ url, path, title, body_id, html, chrome }) for
 * opt-in partial navigation requests carrying the X-OGameX-Partial: 1 header,
 * while leaving full SSR responses, redirects, errors, and AJAX routes untouched.
 */
class HandlePartialNavigation
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = (bool) config('app.partial_nav_enabled', true);
        $isPartialRequest = $enabled
            && $request->isMethod('GET')
            && $request->header('X-OGameX-Partial') === '1';

        if ($isPartialRequest) {
            $request->attributes->set('ogamex_partial', true);
        }

        $response = $next($request);

        $contentType = (string) $response->headers->get('Content-Type', '');
        $isHtmlResponse = str_contains($contentType, 'text/html');

        if ($isHtmlResponse && $request->isMethod('GET')) {
            $this->appendVaryHeader($response, 'X-OGameX-Partial');
        }

        if (!$isPartialRequest || $response->getStatusCode() !== 200) {
            return $response;
        }

        $chrome = $request->attributes->get('ogamex_chrome');
        if (!is_array($chrome)) {
            return $response;
        }

        $jsonResponse = response()->json([
            'url' => $request->fullUrl(),
            'path' => ltrim($request->path(), '/'),
            'title' => config('app.name', 'Laravel'),
            'body_id' => $chrome['body_id'] ?? 'ingamepage',
            'html' => (string) $response->getContent(),
            'chrome' => $chrome,
        ]);

        $this->appendVaryHeader($jsonResponse, 'X-OGameX-Partial');
        $jsonResponse->headers->set('Cache-Control', 'private, no-store, max-age=0');

        // Preserve Server-Timing header set by outer ServerTiming middleware when applied later,
        // and carry over any custom headers that may already have been attached.
        if ($response->headers->has('Server-Timing')) {
            $jsonResponse->headers->set('Server-Timing', (string) $response->headers->get('Server-Timing'));
        }

        return $jsonResponse;
    }

    private function appendVaryHeader(Response $response, string $value): void
    {
        $existing = $response->headers->get('Vary');
        if ($existing === null || $existing === '') {
            $response->headers->set('Vary', $value);
            return;
        }

        $parts = array_map('trim', explode(',', $existing));
        foreach ($parts as $part) {
            if (strcasecmp($part, $value) === 0) {
                return;
            }
        }

        $parts[] = $value;
        $response->headers->set('Vary', implode(', ', $parts));
    }
}
