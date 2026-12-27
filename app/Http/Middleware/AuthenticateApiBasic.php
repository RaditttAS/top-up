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
        $email = $request->getUser();
        $password = $request->getPassword();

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
