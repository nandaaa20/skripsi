<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeCanWrite
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()->isReadOnlyEmployee(), 403, 'Akun pegawai nonaktif hanya dapat melihat data.');

        return $next($request);
    }
}
