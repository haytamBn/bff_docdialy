<?php

namespace App\Api\Tenant\V2\Controllers;

use App\AppointmentType;
use App\Booking;
use App\ConfigBooking;
use App\Http\Controllers\Controller;
use App\Models\Central\CentralDoctor;
use App\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ConfigBookingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete',
            ['only' => ['index', 'store', 'storeSlots', 'getSlots']]);
        $this->middleware('permission:setting-create', ['only' => ['store', 'storeSlots']]);
        $this->middleware('permission:setting-edit', ['only' => ['update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     * @OA\Get(
     *   path="/api/tenant/config/booking/slots/{id}",
     *   summary="get slots config booking",
     *   tags={"BOOKING"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *     @OA\Parameter(
     *         name="type_id",
     *         in="path",
     *         required=true,
     *         description="appointment type id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function getSlots($id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $type_id = $request->query('type_id');

        $data = [];

        $appointment_type = $this->getAppointmentType($id, $type_id);

        if (!$appointment_type) {
            return ResponseBuilder::asSuccess(200)->withMessage('invalid_appointment_type')->withData($data)->build();
        }

        $bookings = $this->getBookings($id);
        $appointment_duration = $appointment_type->duration ?? 15;
        $appointment_color = $appointment_type->color ?? null;
        $all_slots = [];
        $dates = [];

        foreach ($bookings as $booking) {
            $time = $this->getAvailableSlots($booking, $appointment_duration, $type_id);

            $config_booking = ConfigBooking::where('booking_id', $booking->id)
                ->where('appointment_type_id', $type_id)
                ->first();

            $all_slots[] = [
                'day' => $booking->day,
                'booking_id' => $booking->id,
                'slots' => $time
            ];

            if ($config_booking && $config_booking->start_date && $config_booking->end_date) {
                $dates = [
                    'start_date' => $config_booking->start_date ?? null,
                    'end_date' => $config_booking->end_date ?? null
                ];
            }
        }

        $data = array_merge($dates, ['appointment_duration' => $appointment_duration, 'color' => $appointment_color],
            ['data' => $all_slots]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    function getAppointmentType($id, $type_id)
    {
        return AppointmentType::query()
            ->where('id', $type_id)
            ->where('bookOnline', 1)
            ->where('isActive', 1)
            ->where('doctor_id', $id)
            ->first();
    }

    function getBookings($id)
    {
        return Booking::query()
            ->where('doctor_id', $id)
            ->orderByRaw("CASE day
            WHEN 'monday' THEN 1
            WHEN 'tuesday' THEN 2
            WHEN 'wednesday' THEN 3
            WHEN 'thursday' THEN 4
            WHEN 'friday' THEN 5
            WHEN 'saturday' THEN 6
            WHEN 'sunday' THEN 7
            END")
            ->get();
    }

    function getAvailableSlots($booking, $appointment_duration, $type_id): array
    {
        $start_time = Carbon::createFromTimestamp($booking->start_time);
        $end_time = Carbon::createFromTimestamp($booking->end_time);
        $period_slots = CarbonPeriod::since($start_time)->minutes($appointment_duration)->until($end_time);

        $time = [];

        foreach ($period_slots as $slot) {
            $slot_start_time = $slot->toTimeString();

            if ($end_time->toTimeString() != $slot_start_time) {
                $slot_end_time = $slot->addMinutes($appointment_duration)->subSecond()->toTimeString();
                $config_booking = ConfigBooking::where('booking_id', $booking->id)
                    ->where('appointment_type_id', $type_id)
                    ->whereBetween('time', [$slot_start_time, $slot_end_time])
                    ->first();

                $isTaken = (bool) !$config_booking;

                $time[] = [
                    'start_time' => $slot_start_time,
                    'end_time' => $slot_end_time,
                    'isTaken' => $isTaken
                ];
            }
        }

        return $time;
    }


    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/booking/slots/{id}",
     *   summary="Add config booking slot",
     *   tags={"BOOKING"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="config booking object",
     *         @OA\JsonContent(ref="#/components/schemas/ConfigBookingRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function storeSlots($id, Request $request)
    {
        $tenant_id = tenant('id');
        $user = User::find($id);
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $rules = [
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric|gte:start_date',
            'duration' => 'nullable|integer',
            'appointment_type_id' => 'required|integer|exists:appointment_types,id',
            'slots' => 'required|array',
            'slots.*.booking_id' => 'required|integer|exists:bookings,id',
            'slots.*.times' => 'required|array',
            'slots.*.times.*' => 'required|date_format:H:i:s',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $data = $request->except('slots');
        $slots = $request->input('slots', []);

        $configBookingsData = [];
        $existingConfigBookingIds = [];

        $appointment_type = AppointmentType::find($data['appointment_type_id']);
        if (!$appointment_type) {
            return ResponseBuilder::asError(401)->withMessage('appointment_type_not_found')->build();
        }
        $appointment_type_label = appointmentTypeLabel($appointment_type);

        foreach ($slots as $slot) {
            foreach ($slot['times'] as $time) {
                $configBookingData = [
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'appointment_type_id' => $data['appointment_type_id'],
                    'appointment_type' => $appointment_type_label,
                    'duration' => $appointment_type->duration ?? 15,
                    'booking_id' => $slot['booking_id'],
                    'time' => $time,
                ];
                $configBookingExists = ConfigBooking::where($configBookingData)->first();
                if (!$configBookingExists) {
                    $configBookingsData[] = array_merge($configBookingData, [
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now()
                    ]);
                } else {
                    $existingConfigBookingIds[] = $configBookingExists->id;
                }
            }
        }

        ConfigBooking::where('appointment_type_id', $data['appointment_type_id'])
            ->whereNotIn('id', $existingConfigBookingIds)
            ->whereHas('booking', function ($query) use ($id) {
                $query->where('doctor_id', $id);
            })
            ->delete();

        ConfigBooking::insert($configBookingsData);

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user->id)
            ->first();

        if ($central_doctor && $user && $tenant_id) {
            $booking_slots = getFreeSlots($central_doctor);
            // $booking_slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);
            $central_doctor->booking_json = $booking_slots;
            $central_doctor->save();
        }

        $updatedConfigBookingsData = ConfigBooking::whereIn('booking_id',
            array_column($configBookingsData, 'booking_id'))
            ->where('appointment_type_id', $data['appointment_type_id'])
            ->get();

        if ($updatedConfigBookingsData->isNotEmpty()) {
            return ResponseBuilder::success($updatedConfigBookingsData);
        } else {
            if ($updatedConfigBookingsData->isEmpty()) {
                return ResponseBuilder::success();
            }
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_booking_config.')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/doctors/{id}/appointment-types",
     *   summary="List doctor's appointment types",
     *   tags={"Type", "Settings", "BOOKING"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getDoctorAppointmentTypes($id)
    {
        $user = User::find($id);
        if (!$user || !$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $appointment_types = AppointmentType::query()
            ->where('bookOnline', 1)
            ->where('isActive', 1)
            ->where('doctor_id', $id)
            ->orderBy('created_at')
            ->get();

        $data = [
            'office' => null,
            'teleconsultation' => null,
            'at_home' => null,
        ];

        foreach ($appointment_types as $appointment_type) {
            switch (appointmentTypeLabel($appointment_type)) {
                case 'office':
                    $data['office'] = $data['office'] ?: $appointment_type;
                    break;
                case 'teleconsultation':
                    $data['teleconsultation'] = $data['teleconsultation'] ?: $appointment_type;
                    break;
                case 'at_home':
                    $data['at_home'] = $data['at_home'] ?: $appointment_type;
                    break;
                default:
                    return null;
            }
        }

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
}
