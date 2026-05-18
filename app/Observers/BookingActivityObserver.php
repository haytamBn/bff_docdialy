<?php

namespace App\Observers;

use App\Models\Central\ArchivedBookingActivity;
use App\Models\Central\BookingActivity;
use App\Models\Central\BookingActivityCount;
use Carbon\Carbon;

class BookingActivityObserver
{
    /**
     * Handle the booking activity "created" event.
     *
     * @param BookingActivity $bookingActivity
     * @return void
     */
    public function created(BookingActivity $bookingActivity)
    {
        $currentMonth = Carbon::now();

        ArchivedBookingActivity::create($bookingActivity->toArray());

        $bookingActivityCount = BookingActivityCount::where([
            'central_doctor_id' => $bookingActivity->central_doctor_id,
            'central_patient_id' => $bookingActivity->central_patient_id,
            'parameter' => $bookingActivity->parameter,
            'source' => $bookingActivity->source ?? 'website',
        ])
            ->whereYear('updated_at', $currentMonth->year)
            ->whereMonth('updated_at', $currentMonth->month)
            ->first();

        if ($bookingActivityCount) {
            $bookingActivityCount->update([
                'value' => $bookingActivity->value,
            ]);
        } else {
            $bookingActivityCount = BookingActivityCount::create([
                'central_doctor_id' => $bookingActivity->central_doctor_id,
                'central_patient_id' => $bookingActivity->central_patient_id,
                'parameter' => $bookingActivity->parameter,
                'source' => $bookingActivity->source ?? 'website',
                'value' => $bookingActivity->value,
                'updated_at' => $currentMonth,
            ]);
        }
        $bookingActivityCount->increment('count');
    }
}
