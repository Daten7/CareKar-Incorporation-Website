<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Repositories\PrivacyRequestRepository;
use CareKar\Support\Logger;
use CareKar\Support\Validator;

/** Contact form, newsletter (double opt-in) and privacy requests from the public site. */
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

    // ---------------------------------------------------------------- newsletter (double opt-in)

    /**
     * Newsletter sign-up. Marketing email needs the person's prior consent (Data Protection Act
     * 2012 s.40; Electronic Transactions Act 2008 s.50), so the address is only added once its
     * owner clicks the link in the confirmation email.
     */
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

        $email = strtolower($request->input('newsletter_email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $this->flash('error', 'Please enter a valid email address to subscribe.');

            return $this->redirect($back);
        }

        $result = $this->app->messages()->subscribe($email, 'website footer form');
        if ($result['status'] !== 'confirmed') {
            $base = $this->app->config->get('app.url');
            $this->app->mailer()->send($email, 'Please confirm your subscription', 'newsletter-confirm', [
                'confirmUrl' => "{$base}/newsletter/confirm?token={$result['token']}",
                'unsubscribeUrl' => "{$base}/newsletter/unsubscribe?token={$result['token']}",
                'site' => $this->app->config->get('site'),
            ]);
        }
        // Same answer whether or not the address was already subscribed, so the form can't be
        // used to find out who is on the list.
        $this->flash('success', 'Almost done: we have emailed you a link. Click it to confirm your subscription.');

        return $this->redirect($back);
    }

    public function confirmSubscription(Request $request): Response
    {
        $subscriber = $this->app->messages()->subscriberByToken($request->query('token'));
        if ($subscriber === null) {
            $this->flash('error', 'That confirmation link is not valid or has expired. Please sign up again.');

            return $this->redirect('/#newsletter');
        }
        $this->app->messages()->confirmSubscriber((int) $subscriber['id']);
        $this->flash('success', 'Subscription confirmed. Thank you! Every email we send has a link to unsubscribe.');

        return $this->redirect('/');
    }

    public function showUnsubscribe(Request $request): Response
    {
        $token = $request->query('token');
        $subscriber = $this->app->messages()->subscriberByToken($token);

        return $this->view('pages/unsubscribe', ['token' => $subscriber ? $token : '', 'email' => $subscriber['email'] ?? null]);
    }

    public function unsubscribe(Request $request): Response
    {
        $subscriber = $this->app->messages()->subscriberByToken($request->input('token'));
        if ($subscriber !== null) {
            $this->app->messages()->deleteSubscriber((int) $subscriber['id']);
            $this->app->audit('newsletter.unsubscribed', Logger::maskEmail((string) $subscriber['email']));
        }
        $this->flash('success', 'You have been unsubscribed and your email address has been removed from our list.');

        return $this->redirect('/');
    }

    // ---------------------------------------------------------------- privacy requests

    /**
     * A person asks to see, correct or delete their data, or to stop us using it. The request is
     * logged with its legal deadline (Act 843 s.35(10): 40 days; s.39(2): 21 days) and the
     * person gets an acknowledgement.
     */
    public function privacyRequest(Request $request): Response
    {
        $back = '/privacy#request';
        if ($this->isBot($request)) {
            return $this->redirect($back);
        }
        if ($this->rateLimited($request, 'privacy-request', 3, 3600)) {
            $this->flash('error', 'You have sent several requests already. Please email us instead.');

            return $this->redirect($back);
        }

        $data = $request->only(['name', 'email', 'type', 'details']);
        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'type' => 'required|in:' . implode(',', array_keys(PrivacyRequestRepository::TYPES)),
            'details' => 'max:2000',
        ], ['type' => 'request type']);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), $back);
        }

        $typeLabel = PrivacyRequestRepository::TYPES[$data['type']];
        $email = strtolower($data['email']);
        $messageId = $this->app->messages()->create($data['name'], $email, null, "Privacy request: {$typeLabel}", $data['details'] !== '' ? $data['details'] : '(no details given)');
        $id = $this->app->privacyRequests()->create($data['name'], $email, $data['type'], $data['details'] !== '' ? $data['details'] : null, $messageId);
        $privacyRequest = $this->app->privacyRequests()->find($id) ?? [];
        $dueDate = fmt_date((string) ($privacyRequest['due_at'] ?? ''));
        $this->app->audit('privacy.request_received', "request #{$id}", ['type' => $data['type']]);

        $this->app->mailer()->send($email, 'We have received your privacy request', 'privacy-request-received', [
            'request' => $privacyRequest, 'typeLabel' => $typeLabel, 'site' => $this->app->config->get('site'),
        ]);
        $this->app->mailer()->send((string) $this->app->config->get('mail.notify'), "Privacy request ({$typeLabel}): reply by {$dueDate}", 'privacy-request-admin', [
            'request' => $privacyRequest, 'typeLabel' => $typeLabel, 'url' => $this->app->config->get('app.url') . '/admin/privacy',
        ]);

        $this->flash('success', "Thank you. We have received your request and emailed you a confirmation. We will reply by {$dueDate} at the latest.");

        return $this->redirect($back);
    }
}
