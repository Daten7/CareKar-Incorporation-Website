<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Support\Validator;

final class ContactController extends Controller
{
    public const SUBJECTS = ['Quote request', 'Question about a booking', 'Feedback', 'Other'];

    public function show(Request $request): Response
    {
        return $this->view('pages/contact', ['subjects' => self::SUBJECTS]);
    }

    public function store(Request $request): Response
    {
        if ($this->isBot($request)) {
            return $this->redirect('/contact');
        }
        if ($this->rateLimited($request, 'contact', 5, 3600)) {
            $this->flash('error', 'You have sent several messages already. Please call or WhatsApp us instead.');

            return $this->redirect('/contact');
        }

        $data = $request->only(['name', 'email', 'phone', 'subject', 'message']);
        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'subject' => 'required|in:' . implode(',', self::SUBJECTS),
            'message' => 'required|min:10|max:3000',
        ]);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/contact#contact-form');
        }

        $this->app->messages()->create($data['name'], strtolower($data['email']), $data['phone'], $data['subject'], $data['message']);
        $this->app->mailer()->send((string) $this->app->config->get('mail.notify'), "Website message: {$data['subject']}", 'contact-admin', [
            'data' => $data, 'url' => $this->app->config->get('app.url') . '/admin/messages',
        ]);

        $this->flash('success', 'Thanks, ' . $data['name'] . '! Your message has been sent. We usually reply within one working day.');

        return $this->redirect('/contact');
    }

    public function subscribe(Request $request): Response
    {
        $back = $this->app->safeBack($request) . '#newsletter';
        if ($this->isBot($request)) {
            return $this->redirect($back);
        }
        if ($this->rateLimited($request, 'newsletter', 5, 3600)) {
            $this->flash('error', 'Please try again later.');

            return $this->redirect($back);
        }

        $email = $request->input('newsletter_email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $this->flash('error', 'Please enter a valid email address to subscribe.');

            return $this->redirect($back);
        }

        $new = $this->app->messages()->subscribe($email);
        $this->flash('success', $new ? 'You are subscribed to car-care tips and offers. Thank you!' : 'You are already subscribed. Thank you!');

        return $this->redirect($back);
    }
}
