<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiBasic
{
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization', '');
        $email = $request->getUser();
        $password = $request->getPassword();

        // Parse Authorization: Basic directly so this also works in PHP's test client.
        if (is_string($authorization) && str_starts_with($authorization, 'Basic ')) {
            $decoded = base64_decode(substr($authorization, 6), true);

            if ($decoded !== false && str_contains($decoded, ':')) {
                [$email, $password] = explode(':', $decoded, 2);
            }
        }

        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user || ! Hash::check($password ?? '', $user->password)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Email atau password tidak valid.',
                'data' => null,
            ], 401, [
                'WWW-Authenticate' => 'Basic realm="SkinKu API"',
            ]);
        }

        // Basic Auth diverifikasi pada setiap request dan tidak membuat sesi browser.
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
