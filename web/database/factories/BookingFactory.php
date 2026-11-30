<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+10 days');
        $end = (clone $start)->modify('+'.fake()->numberBetween(1, 4).' days');

        $equipment = Equipment::inRandomOrder()->first() ?? Equipment::factory()->create();
        $days = (int) $start->diff($end)->days + 1;
        $rentalFee = $equipment->price_per_day * $days;
        $depositFee = $equipment->deposit_amount;

        return [
            'booking_code' => 'BC-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'user_id' => User::factory()->state(['role' => 'user']),
            'equipment_id' => $equipment->id,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'ktp_photo' => 'ktp/dummy-ktp.jpg',
            'rental_fee' => $rentalFee,
            'deposit_fee' => $depositFee,
            'total_payment' => $rentalFee + $depositFee,
            'status' => 'menunggu_verifikasi',
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    public function forEquipment(Equipment $equipment): static
    {
        return $this->state(function () use ($equipment) {
            $start = fake()->dateTimeBetween('+1 day', '+10 days');
            $end = (clone $start)->modify('+'.fake()->numberBetween(1, 4).' days');
            $days = (int) $start->diff($end)->days + 1;
            $rentalFee = $equipment->price_per_day * $days;

            return [
                'equipment_id' => $equipment->id,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'rental_fee' => $rentalFee,
                'deposit_fee' => $equipment->deposit_amount,
                'total_payment' => $rentalFee + $equipment->deposit_amount,
            ];
        });
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
