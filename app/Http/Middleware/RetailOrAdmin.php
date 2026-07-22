<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Пропускает только admin (role_id=1) и Retail (role_id=6).
 * Остальные роли — 403.
 * Используется для /admin/offline — страница консультанта на точке.
 */
class RetailOrAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user();

        if (!$user) {
            return redirect('/admin/login');
        }

        $allowed = ['admin', 'cashier'];   // name из таблицы roles

        if (!in_array($user->role->name ?? '', $allowed, true)) {
            abort(403, 'Нет доступа.');
        }

        return $next($request);
    }
}