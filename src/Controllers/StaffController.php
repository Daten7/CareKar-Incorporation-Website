<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Support\Validator;

/** Technician portal: clock in/out and work through today's jobs. */
final class StaffController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $userId = $this->userId();
        $today = now()->format('Y-m-d');
        $weekStart = now()->modify('monday this week')->format('Y-m-d');

        $todayMinutes = 0;
        $weekMinutes = 0;
        foreach ($this->app->timeEntries()->between($weekStart, $today, $userId) as $entry) {
            $minutes = TimeEntryRepository::minutes($entry);
            $weekMinutes += $minutes;
            if (str_starts_with((string) $entry['clock_in'], $today)) {
                $todayMinutes += $minutes;
            }
        }

        return $this->view('staff/dashboard', [
            'user' => $this->user(),
            'openEntry' => $this->app->timeEntries()->open($userId),
            'todayMinutes' => $todayMinutes,
            'weekMinutes' => $weekMinutes,
            'jobs' => $this->app->bookings()->forDate($today),
            'tomorrow' => $this->app->bookings()->forDate(now()->modify('+1 day')->format('Y-m-d')),
            'booking' => $this->app->booking(),
        ]);
    }

    public function clock(Request $request): Response
    {
        $entries = $this->app->timeEntries();
        if ($entries->open($this->userId()) === null) {
            $entries->clockIn($this->userId());
            $this->flash('success', 'Clocked in at ' . now()->format('H:i') . '. Have a good shift!');
        } else {
            $entries->clockOut($this->userId());
            $this->flash('success', 'Clocked out at ' . now()->format('H:i') . '.');
        }

        return $this->redirect('/staff');
    }

    /** Start or complete a job. Technicians pick up unassigned jobs when they start them. */
    public function updateJob(Request $request): Response
    {
        $booking = $this->app->bookings()->find((int) $request->param('id'));
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }

        $action = $request->input('action');
        $notes = $request->input('work_notes');
        $mileage = preg_replace('/\D/', '', $request->input('mileage'));
        $validator = Validator::make(['work_notes' => $notes], ['work_notes' => 'max:2000']);
        if ($validator->fails() || !in_array($action, ['start', 'complete'], true)) {
            $this->flash('error', 'Could not update the job. Notes must be under 2000 characters.');

            return $this->redirect('/staff');
        }

        $fields = ['work_notes' => $notes !== '' ? $notes : $booking['work_notes']];
        if ($booking['technician_id'] === null) {
            $fields['technician_id'] = $this->userId();
        }
        if ($mileage !== '' && (int) $mileage <= 2_000_000) {
            $fields['mileage'] = (int) $mileage;
        }

        if ($action === 'start' && in_array($booking['status'], ['pending', 'confirmed'], true)) {
            $fields['status'] = 'in_progress';
            $message = "Started job {$booking['reference']}.";
        } elseif ($action === 'complete' && in_array($booking['status'], ['pending', 'confirmed', 'in_progress'], true)) {
            $fields['status'] = 'completed';
            $message = "Job {$booking['reference']} marked complete. The customer has been notified.";
        } else {
            $this->flash('error', 'That job has already moved on. Refresh to see its latest status.');

            return $this->redirect('/staff');
        }

        $this->app->bookings()->update((int) $booking['id'], $fields);
        if ($fields['status'] === 'completed') {
            $this->afterCompletion(array_merge($booking, $fields));
        }
        $this->flash('success', $message);

        return $this->redirect('/staff');
    }

    /** @param array<string, mixed> $booking */
    private function afterCompletion(array $booking): void
    {
        if ($booking['vehicle_id'] !== null) {
            $this->app->vehicles()->recordService((int) $booking['vehicle_id'], $booking['mileage'] !== null ? (int) $booking['mileage'] : null, (string) $booking['booking_date']);
        }
        $this->app->mailer()->send((string) $booking['email'], "Your car is ready: {$booking['reference']}", 'booking-status', [
            'booking' => $booking,
            'serviceName' => $this->app->booking()->serviceName((string) $booking['service']),
            'site' => $this->app->config->get('site'),
        ]);
    }
}
