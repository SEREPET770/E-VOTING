<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
  public function handle(Request $request, Closure $next)
  {
    $response = $next($request);

    $response->headers->set('X-Frame-Options', 'DENY');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

    if (app()->environment('local')) {
      // Mode development: izinkan Vite dev server (HMR) di localhost:5173
      $response->headers->set(
        'Content-Security-Policy',
        "default-src 'self'; " .
          "script-src 'self' 'unsafe-inline' http://localhost:5173 http://[::1]:5173; " .
          "style-src 'self' 'unsafe-inline' https://fonts.bunny.net http://localhost:5173 http://[::1]:5173; " .
          "font-src 'self' https://fonts.bunny.net data:; " .
          "img-src 'self' data:; " .
          "connect-src 'self' http://localhost:5173 http://[::1]:5173 ws://localhost:5173 ws://[::1]:5173;"
      );
    } else {
      // Mode production: ketat, tidak ada origin eksternal untuk script
      $response->headers->set(
        'Content-Security-Policy',
        "default-src 'self'; " .
          "script-src 'self' 'unsafe-inline'; " .
          "style-src 'self' 'unsafe-inline' https://fonts.bunny.net; " .
          "font-src 'self' https://fonts.bunny.net data:; " .
          "img-src 'self' data:; " .
          "connect-src 'self';"
      );
      // Aktifkan baris ini HANYA setelah aplikasi pakai HTTPS
      // $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    return $response;
  }
}
