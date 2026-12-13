<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Prevent authenticated pages from being stored in browser cache.
        $response->headers->set(
            'Cache-Control',
            'no-store, no-cache, must-revalidate, max-age=0, private'
        );

        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        // Apply browser Back-button protection on every role's dashboard.
        $dashboardRoutes = [
            'student.dashboard',
            'admin.dashboard',
            'instructor.dashboard',
            'customer-service.dashboard',
        ];

        if (
            $request->routeIs(...$dashboardRoutes) &&
            str_contains(
                strtolower($response->headers->get('Content-Type', '')),
                'text/html'
            ) &&
            !$response->isRedirection() &&
            !$response->isEmpty()
        ) {
            $content = $response->getContent();

            if (is_string($content)) {
                $script = <<<'HTML'
<script>
(function () {
    // Create a protected history entry on the dashboard.
    function protectDashboard() {
        window.history.pushState(
            { dashboardBoundary: true },
            '',
            window.location.href
        );
    }

    // Keep the user on the dashboard when Back is pressed.
    protectDashboard();

    window.addEventListener('popstate', function () {
        protectDashboard();

        // Refresh the current dashboard instead of leaving it.
        window.location.reload();
    });
})();
</script>
HTML;

                $content = preg_replace(
                    '/<\/body>/i',
                    $script . '</body>',
                    $content,
                    1
                );

                $response->setContent($content);
            }
        }

        return $response;
    }
}
