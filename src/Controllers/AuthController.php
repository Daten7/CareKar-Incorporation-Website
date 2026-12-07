<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Services\Auth;
use CareKar\Support\Validator;

final class AuthController extends Controller
{
    public const MIN_PASSWORD = 10;

    public function showLogin(Request $request): Response
    {
        return $this->view('auth/login');
    }

    public function login(Request $request): Response
    {
        $email = $request->input('email');
        $password = (string) ($request->post['password'] ?? '');
        if ($email === '' || $password === '') {
            return $this->backWithErrors($request, ['email' => 'Enter your email and password.'], '/login', 'Enter your email and password.');
        }

        $ip = $request->ip((bool) $this->app->config->get('app.trust_proxy'));
        $result = $this->app->auth()->attempt($email, $password, $ip);
        if (!$result['ok']) {
            $this->app->logger()->warning('Failed sign-in', ['ip' => $ip]);
            $this->app->audit('auth.login_failed', \CareKar\Support\Logger::maskEmail($email));

            return $this->backWithErrors($request, ['email' => (string) $result['error']], '/login', (string) $result['error']);
        }
        $this->app->users()->touchLogin((int) $this->app->auth()->id());
        $this->app->audit('auth.login');

        $intended = $this->app->session->pull('intended');
        $target = is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//') ? $intended : $this->app->auth()->homePath();
        $this->flash('success', 'Welcome back, ' . strtok((string) $this->user()['name'], ' ') . '!');

        return $this->redirect($target);
    }

    public function showRegister(Request $request): Response
    {
        return $this->view('auth/register', ['minPassword' => self::MIN_PASSWORD]);
    }

    public function register(Request $request): Response
    {
        if ($this->isBot($request)) {
            return $this->redirect('/');
        }
        if ($this->rateLimited($request, 'register', 5, 3600)) {
            $this->flash('error', 'Too many sign-ups from your connection. Please try again later.');

            return $this->redirect('/register');
        }

        $data = $request->only(['name', 'email', 'phone']);
        $data['password'] = (string) ($request->post['password'] ?? '');
        $data['password_confirmation'] = (string) ($request->post['password_confirmation'] ?? '');

        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'password' => 'required|min:' . self::MIN_PASSWORD . '|max:200',
            'password_confirmation' => 'required|same:password',
        ], ['password_confirmation' => 'Password confirmation']);

        // Privacy notice and terms (Act 843 s.27(2)), and adults only or with a parent's or
        // guardian's permission (s.37: a child's data is special personal data).
        if (($request->post['accept_terms'] ?? '') !== '1') {
            $validator->addError('accept_terms', 'Please confirm you have read the privacy notice and agree to the terms.');
        }

        if (!$validator->fails() && $this->app->users()->findByEmail($data['email']) !== null) {
            $validator->addError('email', 'An account with this email already exists. Try signing in.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/register');
        }

        $id = $this->app->users()->create($data['name'], $data['email'], $data['phone'], Auth::hash($data['password']), 'customer', now_string());
        $this->app->auth()->login($this->app->users()->find($id) ?? []);
        $this->app->users()->touchLogin($id);
        $this->app->logger()->info('Customer registered', ['user_id' => $id]);
        $this->app->audit('account.created', "user #{$id}", [], $id);
        $this->flash('success', 'Your account is ready. Add your car to get maintenance reminders.');

        return $this->redirect('/account');
    }

    public function logout(Request $request): Response
    {
        $this->app->auth()->logout();
        $this->flash('success', 'You have been signed out.');

        return $this->redirect('/');
    }
}
