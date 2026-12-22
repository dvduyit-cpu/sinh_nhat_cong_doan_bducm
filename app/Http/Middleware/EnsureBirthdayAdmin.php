<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureBirthdayAdmin {
    public function handle(Request $request, Closure $next) {
        if (!$request->session()->get('admin')) return redirect()->route('admin')->withErrors(['admin'=>'Vui lòng đăng nhập quản trị.']);
        return $next($request);
    }
}
