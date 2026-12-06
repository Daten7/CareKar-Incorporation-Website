<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Services\Auth;
use CareKar\Support\Validator;

/** Customer area: bookings, saved vehicles with maintenance plans, profile & password. */
final class AccountController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $userId = $this->userId();
        $today = now()->format('Y-m-d');
        $upcoming = [];
        $history = [];
        foreach ($this->app->bookings()->forUser($userId) as $booking) {
            $isUpcoming = in_array($booking['status'], ['pending', 'confirmed', 'in_progress'], true) && $booking['booking_date'] >= $today;
            if ($isUpcoming) {
                $upcoming[] = $booking;
            } else {
                $history[] = $booking;
            }
        }
        usort($upcoming, static fn (array $a, array $b): int => [$a['booking_date'], $a['booking_time']] <=> [$b['booking_date'], $b['booking_time']]);

        $vehicles = [];
        foreach ($this->app->vehicles()->forUser($userId) as $vehicle) {
            $vehicle['plan'] = $vehicle['mileage'] !== null
                ? array_slice($this->app->planner()->plan((int) $vehicle['mileage'], $vehicle['last_service_date'] ? (string) $vehicle['last_service_date'] : null), 0, 4)
                : [];
            $vehicles[] = $vehicle;
        }

        return $this->view('account/dashboard', [
            'user' => $this->user(),
            'upcoming' => $upcoming,
            'history' => $history,
            'vehicles' => $vehicles,
            'booking' => $this->app->booking(),
        ]);
    }

    public function newVehicle(Request $request): Response
    {
        return $this->view('account/vehicle-form', ['vehicle' => null]);
    }

    public function storeVehicle(Request $request): Response
    {
        $data = $this->vehicleInput($request);
        $errors = $this->validateVehicle($data);
        if ($errors !== []) {
            return $this->backWithErrors($request, $errors, '/account/vehicles/new');
        }
        $this->app->vehicles()->create($this->userId(), $data);
        $this->flash('success', "{$data['make']} {$data['model']} added to your garage.");

        return $this->redirect('/account#vehicles');
    }

    public function editVehicle(Request $request): Response
    {
        $vehicle = $this->app->vehicles()->findForUser((int) $request->param('id'), $this->userId());
        if ($vehicle === null) {
            return $this->app->errorResponse(404);
        }

        return $this->view('account/vehicle-form', ['vehicle' => $vehicle]);
    }

    public function updateVehicle(Request $request): Response
    {
        $id = (int) $request->param('id');
        if ($this->app->vehicles()->findForUser($id, $this->userId()) === null) {
            return $this->app->errorResponse(404);
        }
        $data = $this->vehicleInput($request);
        $errors = $this->validateVehicle($data);
        if ($errors !== []) {
            return $this->backWithErrors($request, $errors, "/account/vehicles/{$id}/edit");
        }
        $this->app->vehicles()->update($id, $this->userId(), $data);
        $this->flash('success', 'Vehicle details updated.');

        return $this->redirect('/account#vehicles');
    }

    public function deleteVehicle(Request $request): Response
    {
        $id = (int) $request->param('id');
        $vehicle = $this->app->vehicles()->findForUser($id, $this->userId());
        if ($vehicle === null) {
            return $this->app->errorResponse(404);
        }
        $this->app->vehicles()->delete($id, $this->userId());
        $this->flash('success', "{$vehicle['make']} {$vehicle['model']} removed from your garage.");

        return $this->redirect('/account#vehicles');
    }

    public function cancelBooking(Request $request): Response
    {
        $booking = $this->app->bookings()->find((int) $request->param('id'));
        if ($booking === null || (int) $booking['user_id'] !== $this->userId()) {
            return $this->app->errorResponse(404);
        }
        if (!$this->app->booking()->canCustomerCancel($booking)) {
            $this->flash('error', 'This booking can no longer be cancelled online. Please call us.');

            return $this->redirect('/account');
        }

        $this->app->bookings()->update((int) $booking['id'], ['status' => 'cancelled']);
        $this->app->mailer()->send((string) $this->app->config->get('mail.notify'), "Booking cancelled by customer: {$booking['reference']}", 'booking-admin', [
            'booking' => array_merge($booking, ['status' => 'cancelled']),
            'serviceName' => $this->app->booking()->serviceName((string) $booking['service']),
            'url' => $this->app->config->get('app.url') . '/admin/bookings/' . $booking['id'],
        ]);
        $this->flash('success', "Booking {$booking['reference']} has been cancelled.");

        return $this->redirect('/account');
    }

    public function settings(Request $request): Response
    {
        return $this->view('account/settings', ['user' => $this->user(), 'minPassword' => AuthController::MIN_PASSWORD]);
    }

    public function updateProfile(Request $request): Response
    {
        $data = $request->only(['name', 'phone']);
        $validator = Validator::make($data, ['name' => 'required|max:120', 'phone' => 'phone']);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/account/settings');
        }
        $this->app->users()->updateProfile($this->userId(), $data['name'], $data['phone']);
        $this->flash('success', 'Profile updated.');

        return $this->redirect('/account/settings');
    }

    public function updatePassword(Request $request): Response
    {
        $data = [
            'current_password' => (string) ($request->post['current_password'] ?? ''),
            'password' => (string) ($request->post['password'] ?? ''),
            'password_confirmation' => (string) ($request->post['password_confirmation'] ?? ''),
        ];
        $validator = Validator::make($data, [
            'current_password' => 'required',
            'password' => 'required|min:' . AuthController::MIN_PASSWORD . '|max:200',
            'password_confirmation' => 'required|same:password',
        ], ['password' => 'New password', 'password_confirmation' => 'Password confirmation']);

        $user = $this->user();
        if (!$validator->fails() && !password_verify($data['current_password'], (string) $user['password_hash'])) {
            $validator->addError('current_password', 'Your current password is not correct.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/account/settings#password');
        }

        $this->app->users()->updatePassword((int) $user['id'], Auth::hash($data['password']));
        $this->app->session->regenerate();
        $this->flash('success', 'Password changed.');

        return $this->redirect('/account/settings');
    }

    /** @return array<string, string> */
    private function vehicleInput(Request $request): array
    {
        return $request->only(['make', 'model', 'year', 'plate', 'mileage', 'last_service_date', 'notes']);
    }

    /** @param array<string, string> $data @return array<string, string> */
    private function validateVehicle(array $data): array
    {
        $maxYear = (int) now()->format('Y') + 1;
        $validator = Validator::make($data, [
            'make' => 'required|max:60',
            'model' => 'required|max:60',
            'year' => "between:1960,{$maxYear}",
            'plate' => 'required|plate',
            'mileage' => 'between:0,2000000',
            'last_service_date' => 'date',
            'notes' => 'max:500',
        ], ['last_service_date' => 'Last service date', 'plate' => 'Number plate']);

        if (!$validator->fails() && $data['last_service_date'] !== '' && $data['last_service_date'] > now()->format('Y-m-d')) {
            $validator->addError('last_service_date', 'Last service date cannot be in the future.');
        }

        return $validator->errors();
    }
}
