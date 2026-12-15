<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header bảo mật trình duyệt cho mọi response (BUG-QA6-001) + cache/ETag
 * an toàn cho nội dung công khai (BUG-QA9-002):
 * - HTML storefront/Admin (vỏ giao diện, không dữ liệu người dùng): no-cache + ETag để 304.
 * - API catalog công khai (GET products/categories/brands/collections/colors/sizes):
 *   cache ngắn 60 giây + stale-while-revalidate, kèm ETag.
 * - API Admin / dữ liệu cá nhân: no-store, không ETag.
 * HSTS chỉ gửi khi HTTPS ở production để không khóa nhầm môi trường local.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self)');
        $response->headers->remove('X-Powered-By');

        if ($request->isSecure() && app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->isMethod('GET') && $response->getStatusCode() === 200
            && ! $response->headers->has('Content-Disposition')) {
            if ($this->isPublicCatalog($request)) {
                $response->headers->set('Cache-Control', 'public, max-age=60, stale-while-revalidate=300');
                $this->applyEtag($request, $response);
            } elseif ($request->is('api/v1/admin/*') || $request->is('api/v1/customer/*') || $request->is('api/v1/auth/*')) {
                $response->headers->set('Cache-Control', 'no-store, private');
            } elseif (! $request->is('api/*')) {
                // Vỏ HTML: luôn revalidate, 304 khi không đổi (tiết kiệm payload lớn).
                $response->headers->set('Cache-Control', 'no-cache');
                $this->applyEtag($request, $response);
            }
        }

        return $response;
    }

    private function isPublicCatalog(Request $request): bool
    {
        return (bool) preg_match(
            '#^api/v1/(products|categories|brands|collections|colors|sizes)(/.*)?$#',
            $request->path()
        ) && ! $request->headers->has('Authorization');
    }

    private function applyEtag(Request $request, Response $response): void
    {
        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return; // Streamed/file response: bỏ qua.
        }
        $etag = '"'.md5($content).'"';
        $response->headers->set('ETag', $etag);
        if ($request->headers->get('If-None-Match') === $etag) {
            $response->setStatusCode(304);
            $response->setContent('');
        }
    }
}
