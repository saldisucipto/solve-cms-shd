<?php

namespace App\Modules\Users\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Users\Http\Requests\LoginRequest;
use App\Modules\Users\Services\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authentication,
    ) {}

    public function showLogin(): View
    {
        return view('users::admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->authentication->login(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
            remember: $request->boolean('remember'),
            ip: (string) $request->ip(),
        );

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
