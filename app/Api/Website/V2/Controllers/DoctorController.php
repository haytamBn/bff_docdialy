<?php

namespace App\Api\Website\V2\Controllers;

use App\AppointmentType;
use App\ConfigCustomCareAct;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\CareAct;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatient;
use App\Models\Central\Country;
use App\Models\Central\Speciality;
use App\Models\Central\SpokenLanguage;
use App\Models\Central\SuperSpeciality;
use App\Models\Central\Vote;
use App\Profile;
use App\Traits\DocumentsTrait;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Tenancy;

/**
 * Class DoctorController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Website Doctors",
 *     description="API Endpoints of Authentification"
 * )
 */
class DoctorController extends Controller
{
    use DocumentsTrait;

    /**
     * get random doctors
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/random_doctors",
     *   summary="Get Random doctors",
     *   description="list of random doctors",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="random_number",
     *         in="query",
     *         description="the number of random doctors(default=4)"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function getRandomDoctors(Request $request)
    {
        $random_number = $request->query('random_number', 4);
        $patient_id = $request->query('patient_id', null);
        $lang = $request->header('lang', "fr");

        $listDoctors = [];

        $random_docdialy_doctorsWithTenant = CentralDoctor::whereNull('old_tenant_id')->whereNotNull('tenant_id')->where('is_website_visible',
            true)->inRandomOrder()->limit($random_number)->get();
        $count = count($random_docdialy_doctorsWithTenant);
        if ($count < $random_number) {
            $random_docdialy_doctorsWithoutTenant = CentralDoctor::whereNull('old_tenant_id')->whereNull('tenant_id')->where('is_website_visible',
                true)->inRandomOrder()->limit($random_number - $count)->get();
            $merged = $random_docdialy_doctorsWithTenant->merge($random_docdialy_doctorsWithoutTenant);
            $random_docdialy_doctors = $merged->all();
        } else {
            $random_docdialy_doctors = $random_docdialy_doctorsWithTenant;
        }

        foreach ($random_docdialy_doctors as $doctor) {
            if ($patient_id) {
                $patient = CentralPatient::find($patient_id);
                $listDoctors[] = $this->toArray($doctor, $patient, $lang);
            } else {
                $listDoctors[] = $this->toArray($doctor, null, $lang);
            }
        }
        return ResponseBuilder::success($listDoctors);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(CentralDoctor $doctor, CentralPatient $patient = null, $lang = 'fr'): array
    {
        //$comments=[];
        $avg = 0;
        $total_votes = 0;
        if ($doctor->votes) {
            if (!is_null($doctor->votes->avg('vote'))) {
                $avg = $doctor->votes->avg('vote');
            }
            if (!is_null($doctor->votes->count())) {
                $total_votes = $doctor->votes->count();
            }

            /*foreach ($doctor->votes as $vote){
                $votes['patient_name']=$vote->patient_name;
                $votes['comment']=$vote->comments;
                $comments[]=$votes;
            }*/
        }
        $dataVote = [];
        if ($patient) {
            $vote = Vote::firstWhere([
                ['central_doctor_id', $doctor->id],
                ['central_patient_id', $patient->id]
            ]);
            if ($vote) {
                $dataVote = [
                    'vote' => $vote->vote,
                    'comments' => $vote->comments
                ];
            }
        }

        $user_data = [];
        if ($doctor->tenant_doctor_id && $doctor->tenant_id) {
            $tenant = Tenancy::find($doctor->tenant_id);
            $user_data = $tenant->run(function ($tenant) use ($doctor, $lang) {
                $user = User::find($doctor->tenant_doctor_id);
                if ($user) {
                    $specialities = [];
                    $specialitiesName = [];
                    if ($doctor->specialities) {
                        foreach ($user->specialities as $specialty) {
                            $s = Speciality::find($specialty->speciality_id);
                            if (!$s) {
                                continue;
                            }
                            $fieldName = "name_" . $lang;
                            $name = isset($s->$fieldName) ? $s->$fieldName : $s->name_fr;
                            $specialities[] = [
                                'id' => (string) $s->id,
                                'name' => $name,
                            ];
                            $specialitiesName[] = $name;
                        }
                    }

                    return [
                        'avatar_path' => $user->avatar_path ? $user->getDownloadUrl(3600) : null,
                        'first_name' => ($lang === 'ar' && $user->first_name_ar) ? $user->first_name_ar : ($user->first_name ?? null),
                        'last_name' => ($lang === 'ar' && $user->last_name_ar) ? $user->last_name_ar : ($user->last_name ?? null),
                        'mobile' => $user->booking_mobile ?? null,
                        'professional_status' => $user->professional_status ?? 'doctor',
                        'address' => ($lang === 'ar' && $user->address_ar) ? $user->address_ar : ($user->address ?? null),
                        'specialities' => $specialities,
                        'specialitiesName' => $specialitiesName
                    ];
                }
                return false;
            });
        } else {
            $specialitiesName = [];
            if ($doctor->specialities) {
                $specialities = [];
                foreach ($doctor->specialities as $s) {
                    $fieldName = "name_" . $lang;
                    $name = isset($s->$fieldName) ? $s->$fieldName : $s->name_fr;
                    $specialities[] = [
                        'id' => (string) $s->id,
                        'name' => $name,
                    ];
                    $specialitiesName[] = $name;
                }
            }
        }

        $appointmentsType = $this->getDoctorAppointmentType($doctor);

        $slugkey = $lang === 'fr' ? 'slug' : 'slug_' . $lang;
        $slug = $doctor[$slugkey] ? $doctor[$slugkey] : doctorSlug($doctor,
            $user_data['specialitiesName'] ?? $specialitiesName, $lang);

        return array_merge([
            'id' => $doctor->id,
            'name' => ($lang === 'ar' && $doctor->name_ar) ? $doctor->name_ar : $doctor->name,
            'first_name' => $user_data['first_name'] ?? null,
            'last_name' => $user_data['last_name'] ?? null,
            'professional_status' => $user_data['professional_status'] ?? 'doctor',
            'email' => $doctor->booking_email,
            'phone' => $user_data['mobile'] ?? $doctor->phone,
            'city_id' => $doctor->city_id,
            'address' => $user_data['address'] ?? (($lang === 'ar' && $doctor->address_ar) ? $doctor->address_ar : $doctor->address),
            'tenant_doctor_id' => $doctor->tenant_doctor_id,
            'is_docdialy_doctor' => (bool) $doctor->tenant_doctor_id,
            'is_remote' => $doctor->is_remote,
            'city' => $doctor->city->name ?? '',
            'country' => isset($doctor) && isset($doctor->city) && isset($doctor->city->country) ? $doctor->city->country->name : '',
            'specialities' => $user_data['specialities'] ?? $specialities,
            'slug' => $slug,
            'avg_votes' => $avg,
            'total_votes' => $total_votes,
            'user_connected_vote' => $dataVote,
            'avatar_path' => $user_data['avatar_path'] ?? null,
            'isDocdialy' => $user_data ? true : false
            //'comments' => ($doctor->votes) ? $comments :[]
        ], $appointmentsType);
    }

    /**
     * get doctor appointment-types
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-appointment-types/{id}",
     *   summary="Get details doctor appointment-types",
     *   description="get appointment-types doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorAppointmentType($doctor)
    {
        return [
            'isAtHome' => $doctor ? $doctor->is_home : false,
            'isRemote' => $doctor ? $doctor->is_remote : false,
            'inOffice' => $doctor ? $doctor->is_office : false
        ];
    }

    /**
     * get random doctors
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/sitemap",
     *   summary="Generate sitemap",
     *   description="Generate SiteMap ",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         description="website lang(default=fr)"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function siteMap(Request $request)
    {
        $lang = $request->header('lang', "fr");
        $listDoctors = [];
        //$doctors= CentralDoctor::where('is_website_visible', true)->get();
        $doctors = CentralDoctor::where('is_website_visible', true)->chunk(1000,
            function ($central_doctors) use ($lang, &$listDoctors) {
                foreach ($central_doctors as $central_doctor) {
                    $listDoctors[] = $this->doctorsSiteMapToArray($central_doctor, $lang);
                }

            });
        /*foreach ($doctors as $doctor) {
            $listDoctors[] = $this->doctorsSiteMapToArray($doctor,$lang);
        }*/
        /*$doctors = CentralDoctor::where('is_website_visible', true)->chunk(100, function ($doctors,$lang,$listDoctors) {
            foreach ($doctors as $doctor) {
                $listDoctors[] = $this->doctorsSiteMapToArray($doctor,$lang);
            }
        });*/

        return ResponseBuilder::success($listDoctors);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function doctorsSiteMapToArray(CentralDoctor $doctor, $lang = 'fr'): array
    {

        if ($lang === 'fr') {
            $slug = $doctor->slug;
        } else {
            $fieldName = "slug_" . $lang;
            $slug = isset($doctor->$fieldName) ? $doctor->$fieldName : $doctor->slug;
        }

        return [
            'id' => $doctor->id,
            'name' => ($lang === 'ar' && $doctor->name_ar) ? $doctor->name_ar : $doctor->name,
            'url' => $slug,
            'lastmod' => $doctor->created_at
        ];
    }

    /**
     * get doctor details
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctors/{id}",
     *   summary="Get details doctor",
     *   description="Detail doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID doctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function show($id, Request $request)
    {
        if (isValidUuid($id)) {
            $lang = $request->header('lang', "fr");
            $docdialy_doctor = CentralDoctor::find($id);
            if ($docdialy_doctor && $docdialy_doctor->tenant_doctor_id && $docdialy_doctor->tenant_id) {

                $tenant = Tenancy::find($docdialy_doctor->tenant_id);
                $tenant_appointment_types = $tenant->run(function ($tenant) use ($docdialy_doctor) {
                    $bookOnLineType = AppointmentType::where([
                        ['bookOnline', 1],
                        ['isActive', 1],
                        ['isRemote', 0],
                        ['doctor_id', $docdialy_doctor->tenant_doctor_id]
                    ])->first();
                    $teleconsultationType = AppointmentType::where([
                        ['bookOnline', 1],
                        ['isActive', 1],
                        ['isRemote', 1],
                        ['doctor_id', $docdialy_doctor->tenant_doctor_id]
                    ])->first();
                    return [
                        'inOffice' => (bool) $bookOnLineType,
                        'isRemote' => (bool) $teleconsultationType,
                    ];
                });
                $data = array_merge($this->toArray($docdialy_doctor), $tenant_appointment_types, $lang);

                return ResponseBuilder::success($data);
            }
            return ResponseBuilder::asError(422)->withMessage('is_not_a_docdialy_doctor')->build();
        }
        return ResponseBuilder::asError(422)->withMessage('uuid_invalid')->build();
    }

    /**
     * get doctor details
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctors/votes/{id}",
     *   summary="Get votes for a doctor",
     *   description="Votes doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID doctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function getVotesDoctor($id, Request $request)
    {
        if (isValidUuid($id)) {
            $docdialy_doctor = CentralDoctor::find($id);
            $votes = [];
            if ($docdialy_doctor->tenant_doctor_id && $docdialy_doctor->tenant_id) {
                foreach ($docdialy_doctor->votes as $vote) {
                    $rating['patient_name'] = $vote->patient_name;
                    $rating['comment'] = $vote->comments;
                    $rating['vote'] = $vote->vote;
                    $rating['rating_date'] = $vote->updated_at->timestamp;
                    $votes[] = $rating;
                }
                return ResponseBuilder::success($votes);
            }
            return ResponseBuilder::asError(422)->withMessage('is_not_a_docdialy_doctor')->build();
        }
        return ResponseBuilder::asError(422)->withMessage('uuid_invalid')->build();
    }

    /**
     * get doctor details
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctors/types/{id}",
     *   summary="Get appointment types for doctor",
     *   description="Appointment types for doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID doctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function getAppointmentTypes($id, Request $request)
    {

        if (isValidUuid($id)) {
            $docdialy_doctor = CentralDoctor::find($id);
            if ($docdialy_doctor->tenant_doctor_id && $docdialy_doctor->tenant_id) {

                $tenant = Tenancy::find($docdialy_doctor->tenant_id);
                $tenant_appointment_types = $tenant->run(function ($tenant) use ($docdialy_doctor) {
                    $types = [];
                    $appointmentTypes = AppointmentType::where([
                        ['bookOnline', 1],
                        ['isActive', 1],
                        ['doctor_id', $docdialy_doctor->tenant_doctor_id]
                    ])->get();

                    $flagsAdded = [];

                    foreach ($appointmentTypes as $appointmentType) {
                        $type = [
                            'id' => $appointmentType->id,
                            'label' => $appointmentType->name,
                            'price' => $appointmentType->price,
                            'duration' => $appointmentType->duration,
                            'created_at' => $appointmentType->created_at
                        ];

                        if ($appointmentType->isRemote && !in_array('isRemote', $flagsAdded)) {
                            $type['flag'] = 'isRemote';
                            $flagsAdded[] = 'isRemote';
                            $types[] = $type;
                        } elseif ($appointmentType->isAtHome && !in_array('isAtHome', $flagsAdded)) {
                            $type['flag'] = 'isAtHome';
                            $flagsAdded[] = 'isAtHome';
                            $types[] = $type;
                        } elseif (!in_array('isOffice', $flagsAdded)) {
                            $type['flag'] = 'isOffice';
                            $flagsAdded[] = 'isOffice';
                            $types[] = $type;
                        }
                    }
                    $orderBy = ["isOffice", "isRemote", "isAtHome"];
                    $order = [];
                    foreach ($orderBy as $element) {
                        foreach ($types as $t) {
                            if ($t['flag'] && $t['flag'] == $element) {
                                $order[] = $t;
                            }
                        }
                    }
                    return $order;
                });
                return ResponseBuilder::success($tenant_appointment_types);
            }
            return ResponseBuilder::asError(422)->withMessage('is_not_a_docdialy_doctor')->build();
        }
        return ResponseBuilder::asError(422)->withMessage('uuid_invalid')->build();
    }

    /**
     * get doctors
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctors",
     *   summary="Get doctors",
     *   description="list of doctors",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="number of page (default=1)"
     *     ),
     *   @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         description="offset  of page (default=12)"
     *     ),
     *   @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         description="order by(default=name)"
     *     ),
     *   @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="order(default=asc)"
     *     ),
     *   @OA\Parameter(
     *         name="doctor",
     *         in="query",
     *         description="search by doctor name"
     *     ),
     *   @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="find by appointment_type"
     *     ),
     *   @OA\Parameter(
     *         name="speciality",
     *         in="query",
     *         description="find by speciality"
     *     ),
     *   @OA\Parameter(
     *         name="city",
     *         in="query",
     *         description="find by city"
     *     ),
     *   @OA\Parameter(
     *         name="country",
     *         in="query",
     *         description="find by country"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $patient_id = $request->query('patient_id', null);
        $offset = $request->query('offset', 12);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        $lang = $request->header('lang', "fr");

        $doctors = CentralDoctor::where('is_website_visible', true);

        if ($request->has('type') && $request->filled('type')) {
            switch ($request->type) {
                case 'is_home':
                    $doctors = $doctors->where('is_home', true);
                    break;
                case 'is_office':
                    $doctors = $doctors->where('is_office', true);
                    break;
                case 'is_remote':
                    $doctors = $doctors->where('is_remote', true);
                    break;
            }
        }

        if ($request->has('doctor') && $request->filled('doctor')) {
            $search = $request->doctor;
            $sub_names = explode(' ', $search);

            $doctors = $doctors->where(function ($query) use ($sub_names) {
                foreach ($sub_names as $sub_name) {
                    $query->where(function ($subQuery) use ($sub_name) {
                        $subQuery->where('name', 'ILIKE', "%{$sub_name}%")
                            ->orWhere('name_ar', 'ILIKE', "%{$sub_name}%");
                    });
                }
            });
        }

        if ($request->has('speciality') && $request->filled('speciality')) {
            $specialty = $request->speciality;
            $doctors = $doctors->whereHas('specialities', function ($query) use ($lang, $specialty) {
                $fieldName = "name_" . $lang;
                $query->where(
                    DB::raw("$fieldName"),
                    'ILIKE',
                    $specialty . "%"
                )->orWhere(
                    DB::raw("CONCAT(name_fr,' ',name_en,' ',name_ar)"),
                    'ILIKE',
                    "%" . $specialty . "%"
                );
            });

        }

        if ($request->has('city') && $request->filled('city')) {
            if ($lang === 'ar') {
                $fieldName = 'name_ar';
            } else {
                $fieldName = 'name';
            }

            $doctors = $doctors->whereHas('city', function ($query) use ($request, $fieldName) {
                $query->where(
                    DB::raw($fieldName),
                    'ILIKE',
                    "%" . $request->city . "%"
                );
            });
        }

        $doctors = $doctors->orderByRaw('tenant_id IS NULL ASC')
            ->orderBy($order_by, $order);

        $listDoctors = $doctors->paginate($offset, ['*'], 'page', $page);
        foreach ($listDoctors as $key => $doctor) {
            if ($patient_id) {
                $patient = CentralPatient::find($patient_id);
                $listDoctors[$key] = $this->toArray($doctor, $patient, $lang);
            } else {
                $listDoctors[$key] = $this->toArray($doctor, null, $lang);
            }
        }

        $data = array_merge($listDoctors->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::success($data);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    public function paginate($items, $perPage = 5, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof SupportCollection ? $items : SupportCollection::make($items);
        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page,
            $options);
    }

    /**
     * get countries
     * @return Response
     *
     * @OA\Post(
     *   path="/api/website/countries",
     *   summary="Get countries",
     *   description="list of countries with cities",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function getCountries(Request $request)
    {
        $lang = $request->header('lang', "fr");
        $country = Country::where('name', 'ma')
            ->where('active', 1)->with('cities')->first();
        /*
       foreach ($countries as $country) {
            $data[] = $this->countryToArray($country, $lang);
        }
        */
        if (!$country) {
            return ResponseBuilder::success([]);
        }
        return ResponseBuilder::success([$this->countryToArray($country, $lang)]);
    }

    public function countryToArray(Country $country, $lang = 'fr')
    {
        $cities = [];
        foreach ($country->cities as $city) {
            $c['id'] = $city['id'];
            $c['name'] = $lang === 'ar' ? $city['name_ar'] : $city['name'];
            $cities[] = $c;
        }
        return [
            'id' => $country->id,
            'name' => $country->name,
            'code' => $country->code,
            'currency' => $country->currency,
            'cities' => $cities,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/website/specialities",
     *   summary="Get a list of all specialities",
     *   tags={"Website"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function listSpecialities(Request $request)
    {
        $lang = $request->header('lang', 'fr');
        $order_by = $lang === 'en' ? 'name_en' : 'name_fr';
        $specialities = Speciality::orderBy($order_by, 'asc')->get();

        $listSpecialities = [];
        foreach ($specialities as $speciality) {
            $listSpecialities[] = $this->specialityToArray($speciality, $lang);
        }
        return ResponseBuilder::asSuccess()->withData($listSpecialities)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Speciality  $speciality
     * @return array
     */
    public function specialityToArray(Speciality $speciality, string $lang)
    {
        $fieldName = "name_" . $lang;
        $name = isset($speciality->$fieldName) ? $speciality->$fieldName : $speciality->name_fr;
        return [
            'id' => $speciality->id,
            'name' => $name,
        ];
    }

    /**
     * get doctor profile informations
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-profile/{id}",
     *   summary="Get details doctor informations",
     *   description="Detail doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorProfile($id, Request $request)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }
        $docdialy_doctor = $data['docdialy_doctor'];
        $appointmentsType = $this->getDoctorAppointmentType($docdialy_doctor);
        $specialities = [];
        $lang = $request->header('lang', 'fr');

        if (!$docdialy_doctor->is_docdialy) {
            $specialitiesName = [];
            if ($docdialy_doctor->specialities) {
                foreach ($docdialy_doctor->specialities as $specialty) {
                    $fieldName = "name_" . $lang;
                    $name = isset($specialty->$fieldName) ? $specialty->$fieldName : $specialty->name_fr;
                    $specialities[] = [
                        'id' => (string) $specialty->id,
                        'name' => $name,
                    ];
                    $specialitiesName[] = $name;
                }
            }
            $slugkey = $lang === 'fr' ? 'slug' : 'slug_' . $lang;
            $slug = $docdialy_doctor[$slugkey] ? $docdialy_doctor[$slugkey] : doctorSlug($docdialy_doctor,
                $specialitiesName, $lang);

            $object = [
                'id' => $docdialy_doctor->id,
                'name' => ($lang === 'ar' && $docdialy_doctor->name_ar) ? $docdialy_doctor->name_ar : $docdialy_doctor->name,
                'email' => $docdialy_doctor->booking_email,
                'mobile' => $docdialy_doctor->phone,
                'address' => ($lang === 'ar' && $docdialy_doctor->address_ar) ? $docdialy_doctor->address_ar : $docdialy_doctor->address,
                'country' => $docdialy_doctor->city_id ? $docdialy_doctor->city->country->name : '',
                'is_docdialy' => $docdialy_doctor->is_docdialy,
                'gender' => '',
                'website' => '',
                'avg_votes' => 0,
                'specialities' => $specialities,
                'specialitiesName' => $specialitiesName,
                'facebook' => '',
                'instagram' => '',
                'youtube' => '',
                'linkedin' => '',
                'avatar_path' => null,
                'super_specialities' => [],
                'slug' => $slug
            ];

            return ResponseBuilder::asSuccess()->withData(array_merge($object, $appointmentsType))->build();
        }


        $profile = $data['profile'];
        $super_specialities_data = $data['superspecialities'];

        $doctor = $data['doctor'];
        if ($doctor->specialities) {
            $specialitiesName = [];
            foreach ($doctor->specialities as $specialty) {
                $s = Speciality::find($specialty->speciality_id);
                if (!$s) {
                    continue;
                }
                $fieldName = "name_" . $lang;
                $name = isset($s->$fieldName) ? $s->$fieldName : $s->name_fr;
                if ($s) {
                    $specialities[] = [
                        'id' => (string) $s->id,
                        'name' => $name,
                    ];
                    $specialitiesName[] = $name;
                }
            }
        }


        $avg = 0;
        if ($docdialy_doctor->votes) {
            if (!is_null($docdialy_doctor->votes->avg('vote'))) {
                $avg = $docdialy_doctor->votes->avg('vote');
            }
        }

        $super_specialities = [];
        if ($super_specialities_data) {
            foreach ($super_specialities_data as $sup_s) {
                $label = '';
                switch ($lang) {
                    case 'fr' :
                        $label = $sup_s->name_fr;
                        break;
                    case 'en':
                        $label = $sup_s->name_en;
                        break;
                    case 'ar':
                        $label = $sup_s->name_ar;
                        break;
                }
                $super_specialities[] = [
                    'label' => $label
                ];
            }
        }

        $slugkey = $lang === 'fr' ? 'slug' : 'slug_' . $lang;
        $slug = $docdialy_doctor[$slugkey] ? $docdialy_doctor[$slugkey] : doctorSlug($docdialy_doctor,
            $specialitiesName, $lang);


        $object = [
            'id' => $docdialy_doctor->id,
            'first_name' => ($lang === 'ar' && $doctor->first_name_ar) ? $doctor->first_name_ar : $doctor->first_name,
            'last_name' => ($lang === 'ar' && $doctor->last_name_ar) ? $doctor->last_name_ar : $doctor->last_name,
            'professional_status' => $doctor->professional_status ?? 'doctor',
            'email' => $doctor->booking_email,
            'mobile' => $doctor->booking_mobile,
            'gender' => $doctor->gender,
            'website' => $doctor->website,
            'address' => ($lang === 'ar' && $doctor->address_ar) ? $doctor->address_ar : $doctor->address,
            'avg_votes' => $avg,
            'specialities' => $specialities,
            'facebook' => $profile ? $profile->facebook : '',
            'instagram' => $profile ? $profile->instagram : '',
            'youtube' => $profile ? $profile->youtube : '',
            'linkedin' => $profile ? $profile->linkedin : '',
            'country' => $docdialy_doctor->city_id ? $docdialy_doctor->city->country->name : '',
            'avatar_path' => $doctor->avatar_path ? $doctor->getDownloadUrl(3600) : null,
            'super_specialities' => $super_specialities,
            'is_docdialy' => $docdialy_doctor->is_docdialy,
            'slug' => $slug
        ];

        return ResponseBuilder::asSuccess()->withData(array_merge($object, $appointmentsType))->build();
    }

    /**
     * function commun to get doctor profile and cabinet.
     *
     * @param $id
     * @return array
     */
    public function getDoctorObject($id)
    {
        if (isValidUuid($id)) {
            $docdialy_doctor = CentralDoctor::where(['id' => $id, 'is_website_visible' => true])->first();
            if (!$docdialy_doctor) {
                return ['success' => false, 'message' => 'doctor_not_found', 'status' => 404];
            }
            if ($docdialy_doctor && !$docdialy_doctor->is_docdialy) {
                return ['success' => true, 'docdialy_doctor' => $docdialy_doctor];
            }

            $tenant = Tenancy::find($docdialy_doctor->tenant_id);
            $data = $tenant->run(function ($tenant) use ($docdialy_doctor) {
                $doctor = User::find($docdialy_doctor->tenant_doctor_id);
                $cabinet = Cabinet::firstWhere('tenant_id', $docdialy_doctor->tenant_id);
                $profile = Profile::firstWhere('user_id', $doctor->id);
                $superspecialities = [];
                $spokenLanguages = [];
                if ($profile) {
                    $superspecialitiesID = DB::table('profiles_super_specialities')->where('profile_id',
                        $profile->id)->get()->pluck('super_speciality_id');
                    if ($superspecialitiesID) {
                        $superspecialities = SuperSpeciality::whereIn('id', $superspecialitiesID)->get();
                    }
                    $languagesID = DB::table('profiles_languages')->where('profile_id',
                        $profile->id)->pluck('language_id');
                    if ($languagesID) {
                        $spokenLanguages = SpokenLanguage::whereIn('id', $languagesID)->get();
                    }
                }
                return [
                    'success' => true, 'docdialy_doctor' => $docdialy_doctor, 'doctor' => $doctor,
                    'cabinet' => $cabinet, 'profile' => $profile, 'superspecialities' => $superspecialities,
                    'spokenLanguages' => $spokenLanguages
                ];
            });
            return $data;
        }
        return ['success' => false, 'message' => 'is_not_a_docdialy_doctor', 'status' => 422];
    }

    /**
     * get doctor presentation
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-presentation/{id}",
     *   summary="Get details doctor presentation",
     *   description="Detail doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorPresentation($id, Request $request)
    {
        $lang = $request->header('lang', 'fr');
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }
        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'presentation' => '',
                'first_practice_year' => ''
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $profile = $data['profile'];

        $presentation = '';
        if ($profile) {
            if ($lang === 'ar' && $profile->presentation_ar) {
                $presentation = $profile->presentation_ar;
            } else {
                $presentation = $profile->presentation;
            }
        }
        $object = [
            'presentation' => $presentation,
            'first_practice_year' => $profile ? $profile->first_practice_year : ''
        ];

        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * get doctor images
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-images/{id}",
     *   summary="Get details doctor images",
     *   description="get images doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorImages($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'images' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $profile = $data['profile'];

        $documents = $profile ? $profile->documents()->get() : [];
        $images = [];

        foreach ($documents as $d) {
            if ($d->type === 'image') {
                $download_url = $this->downloadUrl($data['docdialy_doctor'], $data['profile'], $d->id);
                if (!$download_url['status']) {
                    return ResponseBuilder::asError(404)->withMessage(
                        $download_url['message']
                    )->build();
                }
                $images[] = [
                    'download_url' => $download_url['url']
                ];
            }
        }

        $object = [
            'images' => $images
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * get doctor video
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-video/{id}",
     *   summary="Get details doctor video",
     *   description="get video doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorVideo($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'video' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $profile = $data['profile'];

        $documents = $profile ? $profile->documents()->get() : [];
        $video = [];
        foreach ($documents as $d) {
            if ($d->type === 'video') {
                $download_url = $this->downloadUrl($data['docdialy_doctor'], $data['profile'], $d->id);
                if (!$download_url['status']) {
                    return ResponseBuilder::asError(404)->withMessage(
                        $download_url['message']
                    )->build();
                }
                $video = ['download_url' => $download_url['url']];
            }
        }

        $object = [
            'video' => $video
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * get doctor care-acts
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-care-acts/{id}",
     *   summary="Get details doctor vicare-actsdeo",
     *   description="get care-acts doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorCareActs($id, Request $request)
    {

        $data = $this->getDoctorObject($id);
        $lang = $request->header('lang', "fr");
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'care_acts' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $tenant = Tenancy::find($docdialy_doctor->tenant_id);
        $careActs = $tenant->run(function ($tenant) use ($docdialy_doctor, $lang) {
            return $this->careActToArray($docdialy_doctor->tenant_doctor_id, $lang);
        });

        $object = [
            'care_acts' => $careActs,
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    public function careActToArray($careActId, string $lang)
    {
        $care_acts = ConfigCustomCareAct::where('doctor_id', $careActId)->get();
        $listConfig = [];

        foreach ($care_acts as $care_act) {
            /*if ($care_act->source === 'tenant') {
                $careAct = CustomCareAct::find($care_act->care_act_id);
            } else {
                $careAct = CareAct::find($care_act->care_act_id);
            }*/
            $careAct = CareAct::find($care_act->care_act_id);
            if ($careAct) {
                $label = '';
                switch ($lang) {
                    case 'fr' :
                        $label = $careAct->name;
                        break;
                    case 'en':
                        $label = $careAct->name_en;
                        break;
                    case 'ar':
                        $label = $careAct->name_ar;
                        break;
                }
                $listConfig[] = [
                    'id' => $careAct->id,
                    'name' => $label,
                    'code' => $careAct->code,
                ];
            }
        }
        return $listConfig;
    }

    /**
     * get doctor conventions
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-conventions/{id}",
     *   summary="Get details doctor conventions",
     *   description="get conventions doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorConventions($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'conventions' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $profile = $data['profile'];
        $conventions = $profile ? $this->conventionToArray($profile->conventions) : [];
        $object = [
            'conventions' => $conventions
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param $convention
     * @return array
     */
    public function conventionToArray($conventions)
    {
        $data = [];
        foreach ($conventions as $convention) {
            $data[] = [
                'id' => $convention->id,
                'label' => $convention->label,
            ];
        }
        return $data;
    }

    /**
     * get doctor certifications
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-certifications/{id}",
     *   summary="Get details doctor certifications",
     *   description="get certifications doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorCertifications($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'certifications' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $profile = $data['profile'];
        $certifications = $profile ? $this->certificationToArray($profile->certifications) : [];
        $object = [
            'certifications' => $certifications
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param $certifications
     * @return array
     */
    public function certificationToArray($certifications)
    {
        $data = [];
        foreach ($certifications as $certification) {
            $data[] = [
                'id' => $certification->id,
                'label' => $certification->label,
                'year' => $certification->year,
            ];
        }
        return $data;
    }

    /**
     * get doctor appointments
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-appointments/{id}",
     *   summary="Get details doctor appointments",
     *   description="get appointment-types doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id$lang
     */
    public function getDoctorAppointment($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'appointmentTypes' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $tenant = Tenancy::find($docdialy_doctor->tenant_id);
        $appointments = $tenant->run(function ($tenant) use ($docdialy_doctor) {
            $appointments = AppointmentType::where([
                ['isActive', 1],
                ['bookOnline', 1],
                ['doctor_id', $docdialy_doctor->tenant_doctor_id]
            ])->get();
            return $this->appointmentstoArray($appointments);
        });

        $object = [
            'appointmentTypes' => $appointments
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /*
     * Transform the resource into an array.
     *
     * @param $careActId
     * @return arraypositionposition
     */

    /**
     * Transform the resource into an array.
     *
     * @param $appointmentsType
     * @return array
     */
    public function appointmentstoArray($appointments)
    {
        $data = [];
        foreach ($appointments as $appointment) {
            $data[] = [
                'name' => $appointment->name,
                'price' => $appointment->price
            ];
        }
        return $data;
    }

    /**
     * get doctor languages
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-languages/{id}",
     *   summary="Get details doctor languages",
     *   description="get languages doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorLanguages($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'languages' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }


        $spokenLanguages = $data['spokenLanguages'];
        $languages = $spokenLanguages ? $this->languageToArray($spokenLanguages) : [];

        $object = [
            'languages' => $languages
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param $languages
     * @return array
     */
    public function languageToArray($languages)
    {
        $data = [];
        foreach ($languages as $language) {
            $data[] = [
                'id' => $language->id,
                'label' => $language->label,
            ];
        }
        return $data;
    }

    /**
     * get doctor otherplaces
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-otherplaces/{id}",
     *   summary="Get details doctor otherplaces",
     *   description="get otherplaces doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorOtherplaces($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'otherplaces' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $profile = $data['profile'];
        $otherplaces = $profile ? $this->otherPlaceToArray($profile->other_places) : [];

        $object = [
            'otherplaces' => $otherplaces
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param $otherPlace
     * @return array
     */
    public function otherPlaceToArray($otherPlaces)
    {
        $data = [];
        foreach ($otherPlaces as $otherPlace) {
            $data[] = [
                'id' => $otherPlace->id,
                'label' => $otherPlace->label,
            ];
        }
        return $data;
    }

    /**
     * get doctor comments
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-comments/{id}",
     *   summary="Get details doctor comments",
     *   description="get comments doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorComments($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }

        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'comments' => []
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $comments = [];
        foreach ($docdialy_doctor->votes()->orderBy('created_at', 'desc')->get() as $vote) {
            $votes['id'] = $vote->central_patient_id;
            $votes['patient_name'] = $vote->patient_name;
            $votes['comment'] = $vote->comments;
            $votes['created_at'] = $vote->created_at->timestamp;
            $votes['vote'] = $vote->vote;
            $comments[] = $votes;
        }

        $object = [
            'comments' => ($docdialy_doctor->votes) ? $comments : [],
        ];
        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * get doctor profile informations
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/doctor-localization/{id}",
     *   summary="Get details doctor localization",
     *   description="Detail doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID Centraldoctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $id
     */
    public function getDoctorLocalization($id)
    {
        $data = $this->getDoctorObject($id);
        if (!$data['success']) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['message'])->build();
        }
        $docdialy_doctor = $data['docdialy_doctor'];

        if (!$docdialy_doctor->is_docdialy) {
            $object = [
                'is_docdialy' => $docdialy_doctor->is_docdialy,
            ];

            return ResponseBuilder::asSuccess()->withData($object)->build();
        }

        $doctor = $data['doctor'];

        $object = [
            'position' => $doctor->position,
            'address' => $doctor->address,
            'is_docdialy' => $docdialy_doctor->is_docdialy,
        ];

        return ResponseBuilder::asSuccess()->withData($object)->build();
    }

    /**
     * get Doctors Names
     * @return Response
     *
     * @OA\Post(
     *   path="/api/website/doctors/names",
     *   summary="Get Doctors Names",
     *   description="list of names doctor",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function getDoctorsNames()
    {
        $doctor = CentralDoctor::get('name');
        return ResponseBuilder::success($doctor);
    }

    /**
     * get doctor details
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/schema-doctor/{id}",
     *   summary="Get details schema doctor",
     *   description="Detail schema doctor",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="UUID doctor"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function schemaDoctor($id, Request $request)
    {
        if (isValidUuid($id)) {
            $lang = $request->header('lang', "fr");
            $docdialy_doctor = CentralDoctor::find($id);
            if ($docdialy_doctor && $docdialy_doctor->tenant_doctor_id && $docdialy_doctor->tenant_id) {

                $tenant = Tenancy::find($docdialy_doctor->tenant_id);
                $lang = $request->header('lang', 'fr');

                $dataTanancy = $tenant->run(function ($tenant) use ($docdialy_doctor, $lang) {
                    $profile = Profile::firstWhere('user_id', $docdialy_doctor->tenant_doctor_id);
                    $careActToArray = $this->careActToArray($docdialy_doctor->tenant_doctor_id, $lang);
                    return [
                        'careAct' => $careActToArray, 'profile' => $profile,
                        'facebook' => $profile->facebook ?? '',
                        'instagram' => $profile->instagram ?? '',
                        'youtube' => $profile->youtube ?? '',
                        'linkedin' => $profile->linkedin ?? ''
                    ];
                });

                $profile = $dataTanancy['profile'];

                $presentation = '';
                if ($profile) {
                    if ($lang === 'ar' && $profile->presentation_ar) {
                        $presentation = $profile->presentation_ar;
                    } else {
                        $presentation = $profile->presentation;
                    }
                }
                $object = [
                    'presentation' => $presentation,
                    'first_practice_year' => $profile ? $profile->first_practice_year : ''
                ];

                $comments = [];
                foreach ($docdialy_doctor->votes()->orderBy('created_at', 'desc')->get() as $vote) {
                    $votes['@type'] = "Review";
                    $votes['reviewBody'] = $vote->comments;
                    $votes['author'] = [
                        '@type' => 'Person',
                        'name' => $vote->patient_name
                    ];
                    $votes['reviewRating'] = [
                        '@type' => 'Rating',
                        'ratingValue' => $vote->vote,
                        'bestRating' => $vote->vote
                    ];
                    $comments[] = $votes;
                }

                $shema = array_merge($this->toArray($docdialy_doctor), $object);
                $shema['careAct'] = $dataTanancy['careAct'];
                $shema['comments'] = ($docdialy_doctor->votes) ? $comments : [];
                $shema = array_merge($shema, [
                    'facebook' => $dataTanancy['facebook'],
                    'instagram' => $dataTanancy['instagram'],
                    'youtube' => $dataTanancy['youtube'],
                    'linkedin' => $dataTanancy['linkedin'],
                ]);
                return ResponseBuilder::success($shema);
            }
            return ResponseBuilder::asError(422)->withMessage('is_not_a_docdialy_doctor')->build();
        }
        return ResponseBuilder::asError(422)->withMessage('uuid_invalid')->build();
    }
}
