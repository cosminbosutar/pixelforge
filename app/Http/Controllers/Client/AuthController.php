<?php

namespace App\Http\Controllers\Client;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /** Show the sign-in and registration screen.
     *
     * @return Response Auth page.
     */
    public function show(): Response
    {
        return Inertia::render('Auth');
    }

    /** Create an account and establish a session.
     *
     * @param Request $request Registration request.
     *
     * @return RedirectResponse Studio redirect.
     */
    public function register(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $user = User::create($input);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('studio');
    }

    /** Authenticate a user without revealing whether their email exists.
     *
     * @param Request $request Login request.
     *
     * @return RedirectResponse Studio redirect.
     */
    public function login(Request $request): RedirectResponse
    {
        $input = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($input)) {
            return back()->withErrors(['email' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();

        return redirect()->route('studio');
    }

    /** End the current session.
     *
     * @param Request $request Current request.
     *
     * @return RedirectResponse Sign-in redirect.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
