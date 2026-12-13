<?php

namespace App\Services\PrayerMtn;

use App\Jobs\RecordExternalJournalEntry;
use App\Models\Entity;
use App\Models\PrayerMtn\Booking;
use App\Models\PrayerMtn\BookingPayment;
use App\Models\PrayerMtn\Facility;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RetreatBookingService
{
    /*public function createBooking(array $data): Booking
    {
        $facility = Facility::findOrFail($data['facility_id']);
        $checkIn = Carbon::parse($data['check_in_date']);
        $checkOut = Carbon::parse($data['check_out_date']);

        $nights = max(1, $checkIn->diffInDays($checkOut));
        $totalAmount = (float) $facility->rate_per_night * $nights;

        $nextSeq = (Booking::max('id') ?? 0) + 1;
        $bookingRef = sprintf('MTN-%s-%04d', date('Y'), $nextSeq);

        $booking = Booking::create([
            'facility_id' => $facility->id,
            'booking_reference' => $bookingRef,
            'guest_or_group_name' => $data['guest_or_group_name'],
            'phone' => $data['phone'],
            'source_entity_code' => $data['source_entity_code'] ?? null,
            'guests_count' => $data['guests_count'] ?? 1,
            'check_in_date' => $checkIn->toDateString(),
            'check_out_date' => $checkOut->toDateString(),
            'total_amount' => $totalAmount,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);

        $entityId = Entity::where('code', 'PRAYER_MTN')->value('id');
        AuditService::log('prayer_mtn.booking_created', $entityId, Booking::class, $booking->id, [
            'booking_reference' => $bookingRef,
            'facility' => $facility->code,
            'guest' => $booking->guest_or_group_name,
            'total_amount' => $totalAmount,
        ]);

        return $booking;
    }*/

    public function createBooking(array $data): Booking
    {
        $facility = Facility::findOrFail($data['facility_id']);
        $checkIn = Carbon::parse($data['check_in_date'])->toDateString();
        $checkOut = Carbon::parse($data['check_out_date'])->toDateString();

        // Prevent double-booking on overlapping dates
        $conflict = Booking::where('facility_id', $facility->id)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->where('check_in_date', '<', $checkOut)
                ->where('check_out_date', '>', $checkIn);
            })
            ->first();

        if ($conflict) {
            throw new InvalidArgumentException(
                "{$facility->name} is already booked ({$conflict->booking_reference}) from {$conflict->check_in_date->toDateString()} to {$conflict->check_out_date->toDateString()}."
            );
        }

        $nights = max(1, Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)));
        $totalAmount = (float) $facility->rate_per_night * $nights;

        $nextSeq = (Booking::max('id') ?? 0) + 1;
        $bookingRef = sprintf('MTN-%s-%04d', date('Y'), $nextSeq);

        $booking = Booking::create([
            'facility_id' => $facility->id,
            'booking_reference' => $bookingRef,
            'guest_or_group_name' => $data['guest_or_group_name'],
            'phone' => $data['phone'],
            'source_entity_code' => $data['source_entity_code'] ?? null,
            'guests_count' => $data['guests_count'] ?? 1,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'total_amount' => $totalAmount,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);

        $entityId = Entity::where('code', 'PRAYER_MTN')->value('id');
        AuditService::log('prayer_mtn.booking_created', $entityId, Booking::class, $booking->id, [
            'booking_reference' => $bookingRef,
            'facility' => $facility->code,
            'guest' => $booking->guest_or_group_name,
            'total_amount' => $totalAmount,
        ]);

        return $booking;
    }


    public function recordPayment(array $data): BookingPayment
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::connection('prayer_mtn_pgsql')->transaction(function () use ($data, $amount) {
            $booking = Booking::lockForUpdate()->with('facility')->findOrFail($data['booking_id']);

            $payment = BookingPayment::create([
                'booking_id' => $booking->id,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'paid_date' => $data['paid_date'],
                'synced_to_core' => true,
            ]);

            $booking->amount_paid = (float) $booking->amount_paid + $amount;
            if ((float) $booking->amount_paid >= (float) $booking->total_amount && $booking->status === 'pending') {
                $booking->status = 'confirmed';
            }
            $booking->save();

            $entityId = Entity::where('code', 'PRAYER_MTN')->value('id');
            AuditService::log('prayer_mtn.payment_recorded', $entityId, BookingPayment::class, $payment->id, [
                'reference_number' => $payment->reference_number,
                'booking_reference' => $booking->booking_reference,
                'amount' => $amount,
                'method' => $payment->payment_method,
            ]);

            $debitAccount = $payment->payment_method === 'bank_transfer' ? '1010' : '1000';

            RecordExternalJournalEntry::dispatch(
                entityCode: 'PRAYER_MTN',
                referenceNumber: $payment->reference_number,
                description: sprintf(
                    '[%s] Retreat Booking %s - %s (%s)',
                    $booking->facility->code,
                    $booking->booking_reference,
                    $booking->guest_or_group_name,
                    strtoupper($payment->payment_method)
                ),
                entryDate: $payment->paid_date->toDateString(),
                lines: [
                    ['account_code' => $debitAccount, 'debit' => $amount],
                    ['account_code' => '4100', 'credit' => $amount],
                ],
                sourceModule: 'prayer_mtn'
            );

            return $payment;
        });
    }
}

