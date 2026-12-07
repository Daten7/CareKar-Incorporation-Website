<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Services\Auth;
use CareKar\Support\Validator;
use DateTimeImmutable;

/** Workshop admin: bookings, messages, customers, staff accounts, timesheets, exports. */
final class AdminController extends Controller
{
    private const PER_PAGE = 25;

    public function dashboard(Request $request): Response
    {
        $today = now()->format('Y-m-d');
        $monthStart = now()->modify('first day of this month')->format('Y-m-d');
        $bookings = $this->app->bookings();

        return $this->view('admin/dashboard', [
            'counts' => $bookings->countByStatus(),
            'todayCount' => $bookings->countForDate($today),
            'today' => $bookings->forDate($today),
            'upcoming' => $bookings->upcoming(now()->modify('+1 day')->format('Y-m-d'), now()->modify('+7 days')->format('Y-m-d'), 10),
            'unread' => $this->app->messages()->unreadCount(),
            'customers' => $this->app->users()->countByRole('customer'),
            'subscribers' => $this->app->messages()->subscriberCount(),
            'clockedIn' => $this->app->timeEntries()->clockedIn(),
            'popular' => $bookings->popularServices($monthStart, now()->modify('last day of this month')->format('Y-m-d')),
            'booking' => $this->app->booking(),
            'privacyCounts' => $this->app->privacyRequests()->counts(),
            'complianceIssues' => $this->app->compliance()->issueCount(),
        ]);
    }

    public function bookings(Request $request): Response
    {
        $filters = $this->filters($request);
        $page = max(1, (int) $request->query('page', '1'));
        $result = $this->app->bookings()->search($filters, $page, self::PER_PAGE);

        return $this->view('admin/bookings', [
            'filters' => $filters,
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'booking' => $this->app->booking(),
        ]);
    }

    public function booking(Request $request): Response
    {
        $booking = $this->app->bookings()->find((int) $request->param('id'));
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }

        return $this->view('admin/booking', [
            'b' => $booking,
            'technicians' => $this->app->users()->staff(true),
            'times' => $this->app->booking()->allSlotTimes(),
            'booking' => $this->app->booking(),
        ]);
    }

    public function updateBooking(Request $request): Response
    {
        $id = (int) $request->param('id');
        $booking = $this->app->bookings()->find($id);
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }

        $data = $request->only(['status', 'technician_id', 'booking_date', 'booking_time', 'work_notes', 'notify']);
        $validator = Validator::make($data, [
            'status' => 'required|in:' . implode(',', BookingRepository::STATUSES),
            'technician_id' => 'int',
            'booking_date' => 'required|date',
            'booking_time' => 'required|time',
            'work_notes' => 'max:2000',
        ]);
        $techIds = array_map(static fn (array $u): string => (string) $u['id'], $this->app->users()->staff());
        if ($data['technician_id'] !== '' && !in_array($data['technician_id'], $techIds, true)) {
            $validator->addError('technician_id', 'Choose a valid technician.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), "/admin/bookings/{$id}");
        }

        $this->app->bookings()->update($id, [
            'status' => $data['status'],
            'technician_id' => $data['technician_id'] === '' ? null : (int) $data['technician_id'],
            'booking_date' => $data['booking_date'],
            'booking_time' => $data['booking_time'],
            'work_notes' => $data['work_notes'] === '' ? null : $data['work_notes'],
        ]);
        $updated = $this->app->bookings()->find($id) ?? $booking;

        if ($updated['status'] === 'completed' && $booking['status'] !== 'completed' && $updated['vehicle_id'] !== null) {
            $this->app->vehicles()->recordService((int) $updated['vehicle_id'], $updated['mileage'] !== null ? (int) $updated['mileage'] : null, (string) $updated['booking_date']);
        }

        $changed = $updated['status'] !== $booking['status']
            || $updated['booking_date'] !== $booking['booking_date']
            || $updated['booking_time'] !== $booking['booking_time'];
        $notified = false;
        if ($changed && $data['notify'] === '1' && $updated['status'] !== 'pending') {
            $notified = $this->app->mailer()->send((string) $updated['email'], $this->statusSubject($updated), 'booking-status', [
                'booking' => $updated,
                'serviceName' => $this->app->booking()->serviceName((string) $updated['service']),
                'site' => $this->app->config->get('site'),
            ]);
        }

        $this->app->audit('booking.updated', (string) $updated['reference'], array_filter([
            'status' => $updated['status'] !== $booking['status'] ? "{$booking['status']} → {$updated['status']}" : null,
            'moved' => $updated['booking_date'] !== $booking['booking_date'] || $updated['booking_time'] !== $booking['booking_time'] ? true : null,
            'notified' => $notified ?: null,
        ]));
        $this->flash('success', "Booking {$updated['reference']} saved." . ($notified ? ' Customer notified by email.' : ''));

        return $this->redirect("/admin/bookings/{$id}");
    }

    public function exportBookings(Request $request): Response
    {
        $result = $this->app->bookings()->search($this->filters($request), 1, 0);
        $rows = [['Reference', 'Status', 'Date', 'Time', 'Service', 'Customer', 'Email', 'Phone', 'Vehicle', 'Plate', 'Mileage', 'Technician', 'Notes', 'Work notes', 'Created']];
        foreach ($result['rows'] as $b) {
            $rows[] = [
                $b['reference'], $b['status'], $b['booking_date'], $b['booking_time'],
                $this->app->booking()->serviceName((string) $b['service']), $b['name'], $b['email'], $b['phone'],
                trim($b['vehicle_year'] . ' ' . $b['vehicle_make'] . ' ' . $b['vehicle_model']), $b['plate'], $b['mileage'],
                $b['technician_name'], $b['notes'], $b['work_notes'], $b['created_at'],
            ];
        }

        $this->app->audit('export.bookings', null, ['rows' => count($rows) - 1]);

        return $this->csv('bookings-' . now()->format('Y-m-d') . '.csv', $rows);
    }

    public function messages(Request $request): Response
    {
        $unreadOnly = $request->query('filter') === 'unread';

        return $this->view('admin/messages', [
            'messages' => $this->app->messages()->all($unreadOnly),
            'unreadOnly' => $unreadOnly,
        ]);
    }

    public function markMessage(Request $request): Response
    {
        $this->app->messages()->markRead((int) $request->param('id'), $request->input('read', '1') === '1');

        return $this->redirect('/admin/messages');
    }

    public function deleteMessage(Request $request): Response
    {
        $this->app->messages()->delete((int) $request->param('id'));
        $this->flash('success', 'Message deleted.');

        return $this->redirect('/admin/messages');
    }

    public function customers(Request $request): Response
    {
        $q = mb_substr($request->query('q'), 0, 100);

        return $this->view('admin/customers', ['customers' => $this->app->users()->customers($q), 'q' => $q]);
    }

    public function staff(Request $request): Response
    {
        return $this->view('admin/staff', ['staff' => $this->app->users()->staff(), 'me' => $this->userId(), 'minPassword' => AuthController::MIN_PASSWORD]);
    }

    public function createStaff(Request $request): Response
    {
        $data = $request->only(['name', 'email', 'phone', 'role']);
        $data['password'] = (string) ($request->post['password'] ?? '');
        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'role' => 'required|in:staff,admin',
            'password' => 'required|min:' . AuthController::MIN_PASSWORD . '|max:200',
        ], ['password' => 'Temporary password']);
        if (!$validator->fails() && $this->app->users()->findByEmail($data['email']) !== null) {
            $validator->addError('email', 'A user with this email already exists.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/admin/staff#add-staff');
        }

        $this->app->users()->create($data['name'], $data['email'], $data['phone'], Auth::hash($data['password']), $data['role']);
        $this->app->logger()->info('Staff account created', ['by' => $this->userId(), 'role' => $data['role']]);
        $this->app->audit('staff.created', $data['name'], ['role' => $data['role']]);
        $this->flash('success', "{$data['name']} can now sign in. Ask them to change the temporary password.");

        return $this->redirect('/admin/staff');
    }

    public function toggleStaff(Request $request): Response
    {
        $id = (int) $request->param('id');
        $user = $this->app->users()->find($id);
        if ($user === null || $user['role'] === 'customer') {
            return $this->app->errorResponse(404);
        }
        if ($id === $this->userId()) {
            $this->flash('error', 'You cannot deactivate your own account.');

            return $this->redirect('/admin/staff');
        }
        $active = !(int) $user['is_active'];
        $this->app->users()->setActive($id, $active);
        $this->app->audit($active ? 'staff.reactivated' : 'staff.deactivated', (string) $user['name']);
        if (!$active) {
            $this->app->timeEntries()->clockOut($id);
        }
        $this->flash('success', $user['name'] . ($active ? ' re-activated.' : ' deactivated and can no longer sign in.'));

        return $this->redirect('/admin/staff');
    }

    public function timesheets(Request $request): Response
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $from = Validator::isDate($from) ? $from : now()->modify('monday this week')->format('Y-m-d');
        $to = Validator::isDate($to) ? $to : now()->format('Y-m-d');
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $staffId = $request->query('staff') !== '' ? (int) $request->query('staff') : null;

        $entries = $this->app->timeEntries()->between($from, $to, $staffId);
        $totals = [];
        foreach ($entries as &$entry) {
            $entry['minutes'] = TimeEntryRepository::minutes($entry);
            $totals[$entry['name']] = ($totals[$entry['name']] ?? 0) + $entry['minutes'];
        }
        unset($entry);
        ksort($totals);

        if ($request->query('format') === 'csv') {
            $rows = [['Staff', 'Clock in', 'Clock out', 'Hours']];
            foreach ($entries as $e) {
                $rows[] = [$e['name'], $e['clock_in'], $e['clock_out'] ?? 'still clocked in', number_format($e['minutes'] / 60, 2)];
            }

            $this->app->audit('export.timesheets', "{$from} to {$to}", ['rows' => count($rows) - 1]);

            return $this->csv("timesheets-{$from}-to-{$to}.csv", $rows);
        }

        return $this->view('admin/timesheets', [
            'entries' => $entries, 'totals' => $totals, 'from' => $from, 'to' => $to,
            'staffId' => $staffId, 'staff' => $this->app->users()->staff(),
        ]);
    }

    public function exportSubscribers(Request $request): Response
    {
        // Confirmed (double opt-in) subscribers only, with the evidence of consent and a
        // personal unsubscribe link to put in every newsletter (Act 843 s.40; Act 772 s.50).
        $base = $this->app->config->get('app.url');
        $rows = [['Email', 'Consent confirmed', 'Signed up via', 'Unsubscribe link']];
        foreach ($this->app->messages()->subscribers() as $s) {
            $rows[] = [$s['email'], $s['confirmed_at'], $s['consent_source'], "{$base}/newsletter/unsubscribe?token={$s['token']}"];
        }
        $this->app->audit('export.subscribers', null, ['rows' => count($rows) - 1]);

        return $this->csv('subscribers-' . now()->format('Y-m-d') . '.csv', $rows);
    }

    /** @return array{status: string, from: string, to: string, q: string} */
    private function filters(Request $request): array
    {
        $from = $request->query('from');
        $to = $request->query('to');

        return [
            'status' => in_array($request->query('status'), BookingRepository::STATUSES, true) ? $request->query('status') : '',
            'from' => Validator::isDate($from) ? $from : '',
            'to' => Validator::isDate($to) ? $to : '',
            'q' => mb_substr($request->query('q'), 0, 100),
        ];
    }

    /** @param array<string, mixed> $b */
    private function statusSubject(array $b): string
    {
        return match ($b['status']) {
            'confirmed' => "Booking confirmed: {$b['reference']}",
            'in_progress' => "We're working on your car: {$b['reference']}",
            'completed' => "Your car is ready: {$b['reference']}",
            'cancelled' => "Booking cancelled: {$b['reference']}",
            default => "Booking update: {$b['reference']}",
        };
    }

    /**
     * CSV download. Cells that start with = + - @ are prefixed with ' so spreadsheet apps
     * do not execute them as formulas (CSV injection).
     *
     * @param list<list<mixed>> $rows
     */
    private function csv(string $filename, array $rows): Response
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows cedi signs and accents correctly
        foreach ($rows as $row) {
            fputcsv($out, array_map(static function (mixed $v): string {
                $v = (string) ($v ?? '');

                return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
            }, $row), ',', '"', '');
        }
        rewind($out);
        $body = (string) stream_get_contents($out);
        fclose($out);

        return new Response($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Used by templates for "x days ago" style labels. */
    public static function ago(string $datetime): string
    {
        $diff = (new DateTimeImmutable($datetime))->diff(now());

        return match (true) {
            $diff->days >= 1 => $diff->days . 'd ago',
            $diff->h >= 1 => $diff->h . 'h ago',
            default => max(1, $diff->i) . 'm ago',
        };
    }
}
