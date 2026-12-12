<?php

namespace App\Http\Controllers\Store;

use App\Actions\Customers\LoginCodes;
use App\Exceptions\LoginCodeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\SendLoginCodeRequest;
use App\Http\Requests\Store\VerifyLoginCodeRequest;
use App\Support\SeoMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CustomerAuthController extends Controller
{
    public function __construct(private LoginCodes $codes) {}

    public function create(Request $request): Response
    {
        return Inertia::render('Store/Login', [
            // Set after a code went out, the page then asks for the code.
            'email' => $request->session()->get('login_email'),
            'minutes' => LoginCodes::MINUTES_VALID,
        ])->withViewData('meta', new SeoMeta(title: __('Sign in'), index: false));
    }

    public function sendCode(SendLoginCodeRequest $request): RedirectResponse
    {
        $email = $request->validated('email');

        try {
            $this->codes->send($email);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['email' => __('We could not send the code right now. Please try again in a moment.')]);
        }

        $request->session()->put('login_email', $email);

        return to_route('customer.login')->with('success', __('We sent a code to :email.', ['email' => $email]));
    }

    public function verify(VerifyLoginCodeRequest $request): RedirectResponse
    {
        try {
            $customer = $this->codes->verify($request->validated('email'), $request->validated('code'));
        } catch (LoginCodeException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        Auth::guard('customer')->login($customer, remember: true);
        $request->session()->regenerate();
        $request->session()->forget('login_email');

        return redirect()->intended(route('customer.account'));
    }

    /**
     * Back to the email step, for a typo in the address.
     */
    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget('login_email');

        return to_route('customer.login');
    }

    /**
     * Only the buyer session ends. Invalidating the whole session would
     * also sign out an admin using the same browser.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return to_route('home');
    }
}
