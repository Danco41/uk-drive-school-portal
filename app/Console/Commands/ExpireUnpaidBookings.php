<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Notifications\BookingUpdateNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidBookings extends Command
{
    protected $signature = 'bookings:expire-unpaid';

    protected $description = 'Expire unpaid bookings and release their instructor reservations';

    public function handle(): int
    {
        $expiredCount = 0;

        Booking::query()
            ->where('payment_status', 'pending')
            ->where('status', 'awaiting_payment')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$expiredCount) {
                foreach ($bookings as $booking) {
                    $result = DB::transaction(function () use ($booking) {
                        $lockedBooking = Booking::query()
                            ->whereKey($booking->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $lockedBooking ||
                            $lockedBooking->payment_status !== 'pending' ||
                            $lockedBooking->status !== 'awaiting_payment' ||
                            ! $lockedBooking->hold_expires_at ||
                            $lockedBooking->hold_expires_at->isFuture()
                        ) {
                            return null;
                        }

                        $lockedBooking->update([
                            'status' => 'expired',
                        ]);

                        $lockedBooking->sessions()->update([
                            'status' => 'expired',
                            'instructor_id' => null,
                            'instructor_decision' => 'pending',
                            'instructor_responded_at' => null,
                            'instructor_rejection_reason' => null,
                        ]);

                        return [
                            'student' => $lockedBooking->student,
                            'booking_id' => $lockedBooking->id,
                        ];
                    }, 3);

                    if ($result && $result['student']) {
                        $result['student']->notify(
                            new BookingUpdateNotification(
                                'Booking Reservation Expired',
                                'Your unpaid reservation BOOKING-' .
                                $result['booking_id'] .
                                ' has expired because payment was not confirmed within 12 hours. The reserved instructor time has been released. Please make a new booking or contact the school for assistance.',
                                'booking',
                                $result['booking_id']
                            )
                        );

                        $expiredCount++;
                    }
                }
            });

        $this->info(
            "{$expiredCount} unpaid booking(s) expired and released."
        );

        return self::SUCCESS;
    }
}
