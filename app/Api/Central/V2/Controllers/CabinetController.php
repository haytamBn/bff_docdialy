<?php

namespace App\Api\Central\V2\Controllers;

use App\Allowance;
use App\AppointmentType;
use App\ConfigCustomCareAct;
use App\Http\Controllers\Controller;
use App\Jobs\SendCabinetCreatedMailJob;
use App\Models\Central\BookingActivityCount;
use App\Models\Central\Cabinet;
use App\Models\Central\CareAct;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralDoctorSpecialitie;
use App\Models\Central\Cgu;
use App\Models\Central\City;
use App\Models\Central\Country;
use App\Models\Central\Form;
use App\Models\Central\Offer;
use App\Models\Central\Pack;
use App\Models\Central\Speciality;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Services\Cabinet\Create as CreateCabinet;
use App\Services\ProfilePictureDocument\Create as CreateDocument;
use App\Services\ProfilePictureDocument\Destroy as DestroyDocument;
use App\User;
use App\UserSpecialities;
use Auth;
use Carbon\Carbon;
use GuzzleHttp\Client;
use http\Env\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tenancy;

class CabinetController extends Controller
{
    /**
     * Create a new MedicineController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:cabinet-list|cabinet-create|cabinet-edit|cabinet-delete',
            ['only' => ['index', 'store', 'subscriptionsPacks', 'salesmen']]);
        $this->middleware('permission:cabinet-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:cabinet-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:cabinet-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/export",
     *   tags={"BACKOFFICE"},
     *   summary="Export cabinets to excel",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function exportExcel(Request $request)
    {
        App::setLocale('fr');
        $cabinets = Cabinet::query()->with(['city.country', 'createdBy', 'salesman']);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $search = $request->keyword;
            $sub_names = explode(' ', $search);

            $cabinets = $cabinets->where(function ($query) use ($sub_names) {
                foreach ($sub_names as $sub_name) {
                    $query->where(function ($subQuery) use ($sub_name) {
                        $subQuery->where(
                            DB::raw("CONCAT(name, ' ', domain, ' ', mobile)"),
                            'ILIKE',
                            "%{$sub_name}%"
                        );
                    });
                }
            });
        }

        if ($request->has('salesman_id') && $request->filled('salesman_id')) {
            $cabinets = $cabinets->where('salesman_id', $request->salesman_id);
        }

        if ($request->has('statut') && $request->filled('statut')) {
            $cabinets = $cabinets->where('active', $request->statut);
        }

        if ($request->has('city_id') && $request->filled('city_id')) {
            $cabinets = $cabinets->where('city_id', $request->city_id);
        }

        if ($request->has('country_id') && $request->filled('country_id')) {
            $arrayCityId = City::where('country_id', $request->country_id)->pluck('id')->toArray();
            $cabinets = $cabinets->whereIn('city_id', $arrayCityId);
        }

        $cabinets = $cabinets->orderBy('created_at', 'desc')->get();

        $data = [];

        foreach ($cabinets as $cabinet) {
            $city = $cabinet->city;
            $country = $city ? $city->country : null;

            $data[] = [
                'id' => $cabinet->id,
                'name' => $cabinet->name ?? '',
                'email' => $cabinet->email ?? '',
                'mobile' => $cabinet->mobile ?? '',
                'address' => $cabinet->address ?? '',
                'website' => $cabinet->website ?? '',
                'domain' => $cabinet->domain ?? '',
                'fax' => $cabinet->fax ?? '',
                'landline' => $cabinet->landline ?? '',
                'city' => $city->name ?? '',
                'country' => $country->name ?? '',
                'language' => $country->language ?? '',
                'devise' => $country->currency ?? '',
                'devise_code' => $country->code ?? '',
                'apps_lang' => $cabinet->apps_lang ?? '',
                'has_full_application_access' => $cabinet->has_full_application_access ? __('excel.yes') : __('excel.no'),
                'created_by' => (optional($cabinet->createdBy)->first_name ?? '') . ' ' . (optional($cabinet->createdBy)->last_name ?? ''),
                'salesman_id' => (optional($cabinet->salesman)->first_name ?? '') . ' ' . (optional($cabinet->salesman)->last_name ?? ''),
                'created_at' => $cabinet->created_at,
            ];
        }

        if (count($data) != 0) {
            $path = $this->excel_generator($data);
            return ResponseBuilder::success(['url' => $path]);
        }

        return ResponseBuilder::success(['url' => $data]);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Cabinet $cabinet)
    {
        $city = City::firstWhere('id', $cabinet->city_id);
        $country = $city ? Country::firstWhere('id', $city->country_id) : null;

        return [
            'id' => $cabinet->id,
            'email' => $cabinet->email,
            'name' => $cabinet->name,
            'mobile' => $cabinet->mobile,
            'address' => $cabinet->address,
            'website' => $cabinet->website,
            'domain' => $cabinet->domain,
            'fax' => $cabinet->fax,
            'landline' => $cabinet->landline,
            'city' => $city->name ?? null,
            'country' => $country->name ?? null,
            'country_id' => $country->id ?? null,
            'city_id' => $cabinet->city_id,
            'language' => $country->language ?? null,
            'devise' => $country->currency ?? null,
            'devise_code' => $country->code ?? null,
            'apps_lang' => $cabinet->apps_lang,
            'cgu_date' => $cabinet->cgu_date,
            'cgu_old_date' => $cabinet->cgu_old_date,
            'has_full_application_access' => $cabinet->has_full_application_access,
            'created_by' => $cabinet->created_by,
            'salesman' => $cabinet->salesman_id,
        ];
    }

    public function excel_generator($data)
    {
        $styleArray1 = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ],
            'font' => [
                'bold' => true
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'D9D9D9'
                ]
            ]
        ];

        $data_length = count($data);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('excel.cabinets_sheet'));
        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);
        $excel_name = 'cabinets-export.xlsx';
        $filePath = "exports/{$excel_name}";
        $tempDirectory = storage_path("app/temp");
        $tempFilePath = "{$tempDirectory}/{$excel_name}";
        if (!file_exists($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }
        $writer->save($tempFilePath);
        Storage::disk('scaleway')->put($filePath, file_get_contents($tempFilePath));
        unlink($tempFilePath);
        return Storage::temporaryUrl($filePath, now()->addSeconds(3600));
    }

    public function header(Worksheet $sheet, array $styleArray1)
    {
        $sheet->setCellValue('A1', __('excel.id'));
        $sheet->setCellValue('B1', __('excel.name'));
        $sheet->setCellValue('C1', __('excel.email'));
        $sheet->setCellValue('D1', __('excel.mobile'));
        $sheet->setCellValue('E1', __('excel.address'));
        $sheet->setCellValue('F1', __('excel.website'));
        $sheet->setCellValue('G1', __('excel.domain'));
        $sheet->setCellValue('H1', __('excel.fax'));
        $sheet->setCellValue('I1', __('excel.landline'));
        $sheet->setCellValue('J1', __('excel.city'));
        $sheet->setCellValue('K1', __('excel.country'));
        $sheet->setCellValue('L1', __('excel.language'));
        $sheet->setCellValue('M1', __('excel.currency'));
        $sheet->setCellValue('N1', __('excel.currency_code'));
        $sheet->setCellValue('O1', __('excel.apps_lang'));
        $sheet->setCellValue('P1', __('excel.full_access'));
        $sheet->setCellValue('Q1', __('excel.created_by'));
        $sheet->setCellValue('R1', __('excel.salesman_id'));
        $sheet->setCellValue('S1', __('excel.created_at_label'));

        $sheet->getStyle('A1:S1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'S1')->applyFromArray($styleArray1);
        foreach (range('A', 'S') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
        $sheet->setCellValue('B' . $i, '' . ($data['name'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($data['email'] ?? ''));
        $sheet->setCellValue('D' . $i, '' . ($data['mobile'] ?? ''));
        $sheet->setCellValue('E' . $i, '' . ($data['address'] ?? ''));
        $sheet->setCellValue('F' . $i, '' . ($data['website'] ?? ''));
        $sheet->setCellValue('G' . $i, '' . ($data['domain'] ?? ''));
        $sheet->setCellValue('H' . $i, '' . ($data['fax'] ?? ''));
        $sheet->setCellValue('I' . $i, '' . ($data['landline'] ?? ''));
        $sheet->setCellValue('J' . $i, '' . ($data['city'] ?? ''));
        $sheet->setCellValue('K' . $i, '' . ($data['country'] ?? ''));
        $sheet->setCellValue('L' . $i, '' . ($data['language'] ?? ''));
        $sheet->setCellValue('M' . $i, '' . ($data['devise'] ?? ''));
        $sheet->setCellValue('N' . $i, '' . ($data['devise_code'] ?? ''));
        $sheet->setCellValue('O' . $i, '' . ($data['apps_lang'] ?? ''));
        $sheet->setCellValue('P' . $i, '' . ($data['has_full_application_access'] ?? ''));
        $sheet->setCellValue('Q' . $i, '' . ($data['created_by'] ?? ''));
        $sheet->setCellValue('R' . $i, '' . ($data['salesman_id'] ?? ''));
        $sheet->setCellValue('S' . $i,
            !empty($data['created_at']) ? Carbon::parse($data['created_at'])->format('d/m/Y H:i') : '');

        $sheet->getStyle('A' . $i . ':' . 'S' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/check_domain/{domain}",
     *   summary="Check if a domain exists",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Domain",
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Failed operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $domain
     * @param  Request  $request
     */
    public function checkDomainExists($domain, Request $request)
    {
        $rules = [
            'domain' => 'required|string|without_spaces|alpha_num',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (env('APP_ENV') != 'local') {
            $request['domain'] = strtolower($request['domain'] . '.' . env('MAIN_DOMAIN', 'localhost'));
        } else {
            $request['domain'] = strtolower($request['domain'] . '.localhost');
        }

        $cabinet = Cabinet::firstWhere('domain', $request['domain']);
        if (!$cabinet) {
            return ResponseBuilder::asSuccess(200)->withMessage('domain_is_available')->build();
        } else {
            return ResponseBuilder::asError(400)->withMessage('domain_is_not_available')->build();
        }
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/cabinets",
     *   summary="Add Cabinet",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Cabinet object",
     *         @OA\JsonContent(ref="#/components/schemas/CabinetRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function store(Request $request)
    {

        if (env('APP_ENV') != 'local') {
            $request['domain'] = strtolower($request['domain'] . '.' . env('MAIN_DOMAIN', 'localhost'));
        } else {
            $request['domain'] = strtolower($request['domain'] . '.localhost');
        }
        $rules = [
            'name' => 'required|string',
            'domain' => [
                'required', 'string', ' without_spaces', 'unique:domains,domain', function ($attribute, $value, $fail) {
                    if (env('APP_ENV') != 'local') {
                        $domain = strstr($value, '.' . env('MAIN_DOMAIN', 'localhost'), true);
                    } else {
                        $domain = strstr($value, '.localhost', true);
                    }
                    if (!ctype_alnum($domain)) {
                        $fail('The ' . $attribute . ' must be alphanumeric.');
                    }
                },
            ],
            'email' => 'required|email|unique:cabinets',
            'mobile' => 'string',
            'fax' => 'string',
            'landline' => 'string',
            'address' => 'string',
            'website' => 'string',
            'city_id' => 'required|integer',
            'salesman_id' => 'integer|exists:users,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $connectedUser = Auth::user();
        $request->request->add(['created_by' => $connectedUser->id]); //add request
        $createCabinet = new CreateCabinet($request);
        $result = $createCabinet->execute();

        if ($result['success']) {
            $data = $result['data'];
            $cabinet = $data['cabinet'];
            SendCabinetCreatedMailJob::dispatch($cabinet);
            if ($cabinet['has_full_application_access'] === false) {
                $tenant = Tenancy::find($cabinet['tenant_id']);
                $result = $tenant->run(function ($tenant) use ($request) {
                    $role = Role::where('name', 'ADMIN')->first();
                    $role_has_permissions = DB::table("role_has_permissions")->where('role_id', $role->id)->delete();
                    $permissions = Permission::whereIn('module',
                        ['patients', 'settings', 'agenda', 'subscriptions', 'ddr', 'pregnancy'])->pluck('id');
                    $role->syncPermissions($permissions);
                });
                //$role = Role::where('name', 'ADMIN')->first();
                //$role->givePermissionTo(Permission::all());
            }

            return ResponseBuilder::success($this->toArray($data['cabinet']));
        } else {
            return ResponseBuilder::asError(400)->withData($result['errors'])->build();
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/salesmen",
     *   summary="Get a list of all users not admin - salesmen",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function salesmen(Request $request)
    {
        //$offset = $request->query('offset', 10);
        //$order_by = $request->query('order_by', 'name');
        //$order = $request->query('order', 'desc');
        $users = \App\Models\Central\User::orderBy('last_name', 'asc');

        if ($request->has('keyword')) {
            $cities = $users->where(
                DB::raw("CONCAT(first_name,' ',last_name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }
        $data = [];
        foreach ($users->get() as $user) {
            if (!$user->hasRole('ADMIN') && $user->active) {
                $data[] = [
                    'id' => $user->id,
                    'name' => $user->first_name . ' ' . $user->last_name,
                ];
            }
        }

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{id}/activate",
     *   summary="Activate/Deactivate Cabinet along side all of its users related to it",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Activate/Deactivate = True/False",
     *         @OA\Property(property="active", type="boolean")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function activate(Request $request, $id)
    {
        $rules = [
            'active' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::error(404, [], ['cabinet' => 'Cabinet not found.']);
        }

        $status = $request->get('active');

        $cabinet->active = $status;
        $cabinet->save();
        $tenant = Tenancy::find($cabinet->tenant_id);


        if (env('APP_ENV') !== 'local') {

            if ($status) {
                // if ($this->createDNSRecord($cabinet->domain)) { $tenant->addDomains($cabinet->domain)->save(); }
                $this->createDNSRecord($cabinet->domain);
                // else { return ResponseBuilder::error(422, [], ['DNSRecord' => 'An error has occurred while creating the DNS Record']); }
            } else {
                $this->deleteDNSRecord($tenant->get('dns_record_id'));
                // if( $this->deleteDNSRecord($tenant->get('dns_record_id'))) { $tenant->removeDomains($cabinet->domain)->save(); }
                // else { return ResponseBuilder::error(404, [], ['DNSRecord' => 'An error has occurred while deleting the DNS Record']); }
            }
        }

        $result = $tenant->run(function ($tenant) use ($status, $cabinet) {
            return User::where([
                ['email', '!=', $cabinet->email],
                ['active', '!=', $status]
            ])->update(['active' => $status]);
        });

        return ResponseBuilder::success();
    }

    private function createDNSRecord($domain)
    {
        $client = new Client();
        $uri = str_replace('{ZONE_ID}', env('ZONE_ID'), env('URI_CLOUDFLARE'));
        $body = [
            'type' => 'A',
            'name' => $domain,
            'content' => env('IP_VPS'),
            'ttl' => 1,
            'proxied' => true
        ];
        $headers = [
            'X-Auth-Email' => env('X_AUTH_EMAIL_CLOUDFLARE'),
            'X-Auth-Key' => env('X_AUTH_KEY_CLOUDFLARE'),
            'Content-Type' => 'application/json'
        ];

        if (env('APP_ENV') !== 'local') {
            $response = $client->post($uri, [
                'headers' => $headers,
                'json' => $body,
                'http_errors' => false
            ]);
            $response = json_decode($response->getBody(), true);
            if ($response) {
                return $response['success'];
            }

            return false;
        } else {
            return true;
        }
    }

    private function deleteDNSRecord($id)
    {
        $client = new Client();
        $uri = str_replace('{ZONE_ID}', env('ZONE_ID'), env('URI_CLOUDFLARE')) . "/{$id}";
        $headers = [
            'X-Auth-Email' => env('X_AUTH_EMAIL_CLOUDFLARE'),
            'X-Auth-Key' => env('X_AUTH_KEY_CLOUDFLARE'),
            'Content-Type' => 'application/json'
        ];

        if (env('APP_ENV') !== 'local') {
            $response = $client->delete($uri, [
                'headers' => $headers,
                'http_errors' => false
            ]);
            $response = json_decode($response->getBody(), true);
            if ($response) {
                return $response['success'];
            }

            return false;
        } else {
            return true;
        }
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/cabinets/{id}",
     *   summary="Update Cabinet",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Cabinet object",
     *         @OA\JsonContent(ref="#/components/schemas/CabinetRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function update(Request $request, $id)
    {
        // if ($request->has('domain')) {
        // if(env('APP_ENV')!='local'){
        // $request['domain'] = $request['domain'] . '.' . env('MAIN_DOMAIN', 'localhost');
        // }else{
        // $request['domain'] = $request['domain'] . '.localhost' ;
        // }
        // }

        $rules = [
            'name' => 'string',
            'email' => 'email|unique:cabinets,email,' . $id,
            'mobile' => 'string',
            'fax' => 'string',
            'landline' => 'string',
            'address' => 'string',
            'website' => 'string',
            'city_id' => 'integer',
            'salesman_id' => 'integer|exists:users,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::error(404, [], ['cabinet' => 'cabinet_not_found.']);
        }

        $cabinet->update($request->except(['email', 'domain']));
        if ($request->exists('email')) {
            $cabinet->email = $request->get('email');
            $tenant = Tenancy::find($cabinet->tenant_id);
            $tenant->put('email', $request->get('email'));
        }

        $cabinet->save();
        if ($request->has('has_full_application_access')) {
            if ($cabinet->has_full_application_access === false) {
                $tenant = Tenancy::find($cabinet->tenant_id);
                $result = $tenant->run(function ($tenant) use ($request) {
                    $role = Role::where('name', 'ADMIN')->first();
                    $firstAdminUser = User::role($role)
                        ->orderBy('created_at')
                        ->first();
                    $users = User::where('id', '!=', $firstAdminUser->id)->update(['active' => false]);
                    $role_has_permissions = DB::table("role_has_permissions")->where('role_id', $role->id)->delete();
                    //$permissions=Permission::whereIn('module',['patients','settings','agenda','subscriptions','dashboard'])->pluck('id');
                    //$role->syncPermissions($permissions);
                    $role->givePermissionTo(Permission::whereIn('module',
                        ['patients', 'settings', 'agenda', 'subscriptions'])->get());
                });
            } else {
                $tenant = Tenancy::find($cabinet->tenant_id);
                $result = $tenant->run(function ($tenant) use ($request) {
                    $role = Role::where('name', 'ADMIN')->first();
                    $role_has_permissions = DB::table("role_has_permissions")->where('role_id', $role->id)->delete();
                    $role->givePermissionTo(Permission::all());
                });
            }
        }


        $doctors = CentralDoctor::where('tenant_id', $cabinet->tenant_id)->update(['city_id' => $request->city_id]);

        return ResponseBuilder::success($this->toArray($cabinet));
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{id}/is_website_visible",
     *   summary="Allows all doctors in a cabinet to be (or not) visible in `website`",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Show/Hide = True/False",
     *         @OA\Property(property="is_website_visible", type="boolean")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function isWebsiteVisible(Request $request, $id)
    {
        $rules = [
            'is_website_visible' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::error(404, [], ['cabinet' => 'Cabinet not found.']);
        }

        CentralDoctor::where('tenant_id',
            $cabinet->tenant_id)->update(['is_website_visible' => $request->get('is_website_visible')]);

        return ResponseBuilder::success();
    }

    /**
     * List cabinets in the database with ability
     * to search with either name or domain or mobile
     * and order and paginate with possible fields.
     */
    public function listCabinets(Request $request)
    {
        //$isActive = $request->get('isActive', true);
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'expiration_date');
        $order = $request->query('order', 'desc');
        $sorted_by = null;
        $sortableFields = ['expiration_date', 'city_name', 'is_website_visible', 'remaining_patients'];
        $cabinets = Cabinet::query();

        if ($request->has('keyword')) {
            $search = $request->keyword;
            $sub_names = explode(' ', $search);

            $cabinets = $cabinets->where(function ($query) use ($sub_names) {
                foreach ($sub_names as $sub_name) {
                    $query->where(function ($subQuery) use ($sub_name) {
                        $subQuery->where(
                            DB::raw("CONCAT(name, ' ', domain, ' ', mobile)"),
                            'ILIKE',
                            "%{$sub_name}%"
                        );
                    });
                }
            });
        }
        if ($request->has('salesman_id') && $request->filled('salesman_id')) {
            $cabinets = $cabinets->where('salesman_id', $request->salesman_id);
        }

        if ($request->has('statut') && $request->filled('statut')) {
            $cabinets = $cabinets->where('active', $request->statut);
        }
        if ($request->has('cgu_is_confirmed') && $request->filled('cgu_is_confirmed')) {
            $last_actif_cgu = Cgu::where('active', true)->orderBy('publication_date', 'desc')->first();
            $publication_date = $last_actif_cgu ? $last_actif_cgu->publication_date : null;
            $is_confirmed = filter_var($request->cgu_is_confirmed, FILTER_VALIDATE_BOOLEAN);
            $cabinets = $cabinets->where(function ($query) use ($is_confirmed, $publication_date) {
                if ($is_confirmed) {
                    $query->where('cgu_date', '>', $publication_date);
                } else {
                    $query->where('cgu_date', '<=', $publication_date)->orWhereNull('cgu_date');
                }
            });
        }
        if ($request->has('city_id') && $request->filled('city_id')) {
            $cabinets = $cabinets->where('city_id', $request->city_id);
        }
        if ($request->has('country_id') && $request->filled('country_id')) {
            $arrayCityId = city::where('country_id', $request->country_id)->pluck('id')->toArray();
            $cabinets = $cabinets->whereIn('city_id', $arrayCityId);
        }


        if (in_array($order_by, $sortableFields, true)) {
            if ($order === 'desc') {
                $cabinets = $cabinets->get()->sortByDesc($order_by);
            } else {
                $cabinets = $cabinets->get()->sortBy($order_by);
            }
        } else {
            $cabinets = $cabinets->orderBy($order_by, $order)->get();
        }

        $listCabinets = $this->paginate($cabinets, $offset, $page);
        $listCabinets = $listCabinets->toArray();
        $data = array_merge($listCabinets, ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Show Details of a specific Cabinet
     *
     * @param  Cabinet  $cabinet
     *Commit 4943cd09: Add Backoffice CabinetController @listCabinet and @showCabinet features. @return \Illuminate\Http\Response
     */
    public function showCabinet($id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }

        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::where([
            ['cabinet_id', $id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ])->first();

        $offer = $subscription ? Offer::firstWhere('id', $subscription->offer_id) : [];

        return ResponseBuilder::success($this->toArray($cabinet));
    }

    /**
     * get name Cabinet
     *
     * @param  Cabinet  $cabinet
     *Commit 4943cd09: Add Backoffice CabinetController @listCabinet and @showCabinet features. @return \Illuminate\Http\Response
     */
    public function showCabinetName($id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
        return ResponseBuilder::success(['name' => $cabinet->name]);
    }

    /**
     * get name Cabinet subscription
     *
     * @param  Cabinet  $cabinet
     *Commit 4943cd09: Add Backoffice CabinetController @listCabinet and @showCabinet features. @return \Illuminate\Http\Response
     */
    public function showCabinetOffer($id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }

        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::where([
            ['isActive', 1],
            ['cabinet_id', $id],
        ])->first();

        $offer = $subscription ? Offer::firstWhere('id', $subscription->offer_id) : [];

        return ResponseBuilder::success($this->cabinetAndSubscriptionPackToArray($subscription, $offer));
    }

    /**
     * Transform the resource into an array.
     *
     * @param $cabinet
     * @param $subscription
     * @param $offer
     * @return array
     */
    public function cabinetAndSubscriptionPackToArray($subscription, $offer)
    {
        return [
            'subscrption_details' => $subscription ? [
                'id' => $subscription->id,
                'start_date' => $subscription->start_date,
                'end_date' => $subscription->end_date,
            ] : [],
            'current_offer' => $offer ? [
                'id' => $offer->id,
                'name' => $offer->name,
                'nbr_patients' => $offer->nbr_patients,
                'nbr_minutes_teleconsultation' => $offer->nbr_minutes_teleconsultation,
                'nbr_users' => $offer->nbr_users,
                'nbr_sms' => $offer->nbr_sms,
                'storage_size' => $offer->storage_size,
            ] : []
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/users",
     *   summary="List users of Cabinet",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function listUsers($id, Request $request)
    {
        // $isActive = $request->get('isActive', true);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $page = $request->query('page', 1);

        $cabinet = Cabinet::find($id);
        if ($cabinet) {
            $tenant = Tenancy::find($cabinet->tenant_id);
            $listUsers = $tenant->run(function () use ($request, $order_by, $order, $cabinet) {
                // $tenant_users = $users::where('active', $isActive);
                $tenant_users = User::orderBy($order_by, $order);

                if ($request->has('keyword')) {
                    $tenant_users = User::where(
                        DB::raw("CONCAT(first_name, ' ', last_name, ' ', mobile)"),
                        'ILIKE',
                        "%" . $request->keyword . "%"
                    );
                }
                $users = $tenant_users->get();
                $listUsers = [];
                foreach ($users as $user) {
                    $listUsers[] = $this->userToArray($user, $cabinet);
                }
                return $listUsers;
            });


            $users = $this->paginate($listUsers, $offset, $page);
            $data = array_merge($users->toArray(), ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::asSuccess()->withData($data)->build();
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function userToArray(User $user, Cabinet $cabinet)
    {
        $userRole = $user->roles->all();
        $permissions = [];
        $roles = [];

        foreach ($userRole as $role) {
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=",
                "permissions.id")
                ->where("role_has_permissions.role_id", $role->id)
                ->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {
                    $permissions[] = $permission->toArray();
                }
            }

            $roles[] = [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => ($permissions) ? $permissions : []
            ];
        }


        $parents = [];

        if ($user->parents) {
            foreach ($user->parents as $parent) {
                $parents[] = [
                    'id' => $parent->id,
                    'email' => $parent->email,
                    'first_name' => $parent->first_name,
                    'last_name' => $parent->last_name
                ];
            }
        }
        $validSpecialities = [];
        if ($user->specialities) {
            foreach ($user->specialities as $speciality) {
                $exists = Speciality::where('id', $speciality->speciality_id)->exists();
                if ($exists) {
                    $validSpecialities[] = $speciality;
                }
            }
        }
        return [
            'id' => $user->id,
            'email' => $user->email,
            'booking_email' => $user->booking_email,
            'booking_mobile' => $user->booking_mobile ?? null,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'cin' => $user->cin,
            'inp' => $user->inp,
            'specialities' => $validSpecialities,
            'gender' => $user->gender,
            'birth_date' => $user->birth_date,
            'mobile' => $user->mobile,
            'landline' => $user->landline,
            'address' => $user->address,
            'status' => $user->status,
            'active_from' => $user->active_from,
            'active_to' => $user->active_to,
            'access_from' => $user->access_from,
            'access_to' => $user->access_to,
            'parents' => ($parents) ? $parents : [],
            'isDoctor' => $user->getIsDoctorAttribute(),
            'isAdmin' => $user->hasRole('ADMIN'),
            'form_id' => $user->form_id,
            'website' => $user->website,
            'avatar_path' => $user->avatar_path,
            'avatar_size' => $user->size,
            'avatar_download_link' => $user->avatar_path ? $user->getDownloadUrl(3600) : null,
            'office_location' => $user->office_location,
            'position' => $user->position,
            'form_name' => $user->form_name,
            'form' => $user->form,
            'roles' => $roles,
            'active' => $user->active,
            'domain' => $cabinet->domain,
            'professional_status' => $user->professional_status

        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/doctors",
     *   summary="List doctors of Cabinet",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function listDoctors($id, Request $request)
    {
        // $isActive = $request->get('isActive', true);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $page = $request->query('page', 1);

        $cabinet = Cabinet::find($id);
        if ($cabinet) {
            $tenant = Tenancy::find($cabinet->tenant_id);
            $listUsers = $tenant->run(function () use ($order_by, $order, $cabinet) {
                $tenant_users = User::orderBy($order_by, $order);

                $users = $tenant_users->get();
                $listUsers = [];
                foreach ($users as $user) {
                    if ($user->getIsDoctorAttribute()) {
                        $listUsers[] = $this->userToArray($user, $cabinet);
                    }
                }

                return $listUsers;
            });

            $users = $this->paginate($listUsers, $offset, $page);
            $data = array_merge($users->toArray(), ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::asSuccess()->withData($data)->build();
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/users/{user_id}",
     *   summary="show user in Cabinet",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         description="user id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     *
     * @param  Request  $request
     */
    public function showUser($id, $user_id)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {

            $tenant = Tenancy::find($cabinet->tenant_id);
            $user = $tenant->run(function () use ($user_id, $cabinet) {
                $user = User::find($user_id);
                if ($user) {
                    return $this->userToArray($user, $cabinet);
                } else {
                    return [];
                }
            });

            return ResponseBuilder::success($user);
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
    }

    /**
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{cabinet_id}/users/{user_id}",
     *   summary="show user in Cabinet",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         description="user id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     *
     * @param  Request  $request
     */
    public function appointmentTypes($id, $user_id)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {

            $tenant = Tenancy::find($cabinet->tenant_id);
            $data = $tenant->run(function () use ($user_id, $cabinet) {
                $user = User::where('id', $user_id)->first();
                if (!$user || !$user->isDoctor) {
                    return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
                }

                $appointment_types = AppointmentType::query()
                    ->where('bookOnline', 1)
                    ->where('isActive', 1)
                    ->where('doctor_id', $user_id)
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
                    }
                }

                return $data; // ✅ return it
            });

            return ResponseBuilder::success($data);
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/roles-with-permissions",
     *   summary="Get cabinet roles",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     *
     */
    public function getTenantRoles($id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);

        $roles = $tenant->run(function () {
            return Role::with('permissions')->orderBy('created_at', 'asc')->get()->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'isDoctor' => $role->isDoctor,
                    'guard_name' => $role->guard_name,
                    'created_at' => $role->created_at,
                    'updated_at' => $role->updated_at,
                    'permissions' => $role->permissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'label' => $permission->label,
                            'guard_name' => $permission->guard_name,
                            'module' => $permission->module ?? null,
                            'created_at' => $permission->created_at,
                            'updated_at' => $permission->updated_at,
                        ];
                    }),
                ];
            })->values();
        });

        return ResponseBuilder::success($roles);
    }

    /**
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/permissions",
     *   summary="Get cabinet permissions",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     */
    public function showTenantPermissions($id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);

        $permissions = $tenant->run(function () {
            return Permission::all()->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'label' => $permission->label,
                    'guard_name' => $permission->guard_name,
                    'module' => $permission->module ?? null,
                    'created_at' => $permission->created_at,
                    'updated_at' => $permission->updated_at
                ];
            });
        });

        return ResponseBuilder::success($permissions);
    }

    /**
     * @OA\put(
     *   path="/api/backoffice/cabinets/{id}/roles/{role_id}",
     *   summary="update cabinet roles",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *     *  @OA\Parameter(
     *         name="role_id",
     *         in="path",
     *         required=true,
     *         description="role id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     */
    public function updateRolePermissions($id, $role_id, Request $request)
    {

        $rules = [
            'permissions' => 'required|array|min:1',
            'isDoctor' => 'nullable|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant_id = $cabinet->tenant_id;
        $tenant = Tenancy::find($tenant_id);

        $role = $tenant->run(function () use ($role_id, $request, $tenant_id) {
            $role = Role::find($role_id);

            if (!$role) {
                return ['success' => false, 'message' => 'role_not_found', 'code' => 404];
            }

            $role->permissions()->sync($request->permissions);
            tenantCacheFlush('me', $tenant_id, null, true);
            if ($request->filled('isDoctor') && $request->isDoctor) {
                $role->isDoctor = $request->isDoctor;
                $role->save();
            }

            return [
                'success' => true,
                'id' => $role->id,
                'name' => $role->name,
                'isDoctor' => $role->isDoctor,
                'guard_name' => $role->guard_name,
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at,
                'permissions' => $role->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'label' => $permission->label,
                        'guard_name' => $permission->guard_name,
                        'module' => $permission->module ?? null,
                        'created_at' => $permission->created_at,
                        'updated_at' => $permission->updated_at,
                    ];
                }),
            ];
        });

        if (!$role['success']) {
            return ResponseBuilder::asError($role['code'])->withMessage($role['message'])->build();
        }
        return ResponseBuilder::success($role);
    }

    /**
     * @OA\Post(
     *   path="/api/backoffice/cabinets/{id}/roles/{role_id}",
     *   summary="update cabinet roles",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *  @OA\Parameter(
     *         name="role_id",
     *         in="path",
     *         required=true,
     *         description="role id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     */
    public function createRoleWithPermissions($id, Request $request)
    {
        $rules = [
            'name' => 'required|string',
            'isDoctor' => 'required|boolean',
            'permissions' => 'required|array|min:1',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant_id = $cabinet->tenant_id;
        $tenant = Tenancy::find($tenant_id);

        $roles = $tenant->run(function () use ($request, $tenant_id) {
            $role = Role::create([
                'name' => $request->name,
                'isDoctor' => $request->isDoctor,
                'guard_name' => 'api',
            ]);

            $role->permissions()->sync($request['permissions']);
            tenantCacheFlush('me', $tenant_id, null, true);

            return [
                'id' => $role->id,
                'name' => $role->name,
                'isDoctor' => $role->isDoctor,
                'guard_name' => $role->guard_name,
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at,
                'permissions' => $role->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'label' => $permission->label,
                        'guard_name' => $permission->guard_name,
                        'module' => $permission->module ?? null,
                        'created_at' => $permission->created_at,
                        'updated_at' => $permission->updated_at,
                    ];
                }),
            ];
        });

        return ResponseBuilder::success($roles);
    }

    /**
     * @OA\Delete(
     *   path="/api/backoffice/cabinets/{id}/roles/{role_id}",
     *   summary="Delete a role from a cabinet's tenant",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Cabinet ID"
     *     ),
     *   @OA\Parameter(
     *         name="role_id",
     *         in="path",
     *         required=true,
     *         description="Role ID"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}})
     */
    public function deleteRolePermissions($id, $role_id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);

        $result = $tenant->run(function () use ($role_id) {
            $role = Role::find($role_id);

            if (!$role) {
                return ['success' => false, 'message' => 'role_not_found', 'code' => 404];
            }

            if ($role->name === 'ADMIN' || $role->name === 'MEDECIN' || $role->name === 'MEDECIN_REMPLACANT' || $role->name === 'ASSISTANTE') {
                return ['success' => false, 'message' => 'cannot_delete_ADMIN_role', 'code' => 403];
            }

            if ($role->users()->exists()) {
                return ['success' => false, 'message' => 'role_in_use_by_users', 'code' => 403];
            }

            $role->permissions()->detach();
            $role->delete();

            return [
                'success' => true,
                'id' => $role->id,
                'name' => $role->name,
                'isDoctor' => $role->isDoctor,
                'guard_name' => $role->guard_name,
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at,
                'permissions' => $role->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'label' => $permission->label,
                        'guard_name' => $permission->guard_name,
                        'module' => $permission->module ?? null,
                        'created_at' => $permission->created_at,
                        'updated_at' => $permission->updated_at,
                    ];
                }),
            ];

        });

        if (!$result['success']) {
            return ResponseBuilder::asError($result['code'])->withMessage($result['message'])->build();
        }
        return ResponseBuilder::success($result);
    }

    /**
     * Store avatar for a tenant user.
     *
     * @param  int  $id
     * @param  int  $user_id
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function storeAvatar($id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
        $rules = [
            'file' => 'required|mimes:png,jpeg,jpg',
            'file_name' => 'required',
            'size' => 'required|numeric|max:80000000', // 80MB
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }
        $tenant = Tenancy::find($cabinet->tenant_id);
        $result = $tenant->run(function () use ($user_id, $request) {
            $user = User::find($user_id);
            if (!$user) {
                return ['success' => false, 'message' => 'user_not_found'];
            }
            if ($user->avatar_path && $user->size) {
                $destroyer = new DestroyDocument($user_id, $user->avatar_path, $user->size, $request);
                $destroyer->execute();
                $user->avatar_path = null;
                $user->size = null;
                $user->save();
            }
            $creator = new CreateDocument($user_id, $request);
            return $creator->execute();
        });
        if (!$result['success']) {
            return ResponseBuilder::asError(500)->withMessage($result['message'] ?? $result['errors'])->build();
        }
        return ResponseBuilder::asSuccess(200)->withData(['data' => $result['data']['avatar_path']])->build();
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{id}/users/{user_id}",
     *   summary="Update user of a Cabinet.",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Cabinet id"
     *     ),
     *   @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Tenant User object",
     *         @OA\JsonContent(ref="#/components/schemas/UserRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     * @param  int  $id
     * @return Response
     */
    public function updateUser($id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {
            $rules = [
                'cin' => 'min:5',
                'active_from' => 'nullable|date|date_format:Y-m-d',
                'access_from' => 'nullable|date_format:H:i',
                'access_to' => 'nullable|date_format:H:i|after:access_from',
                'professional_status' => 'nullable|in:doctor,professor,center,none',
            ];

            if ($request->has('birth_date')) {
                $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
            }
            if ($request->has('gender')) {
                $rules['gender'] = 'in:male,female';
            }

            if ($request->has('form_id')) {
                $rules['form_id'] = 'numeric|min:1';
            }

            if ($request->has('form_name')) {
                $rules['form_name'] = 'string';
            }

            if ($request->has('form')) {
                $rules['form'] = 'string';
            }

            if ($request->has('active_from') && $request->get('active_from') != $request->get('active_to')) {
                $rules['active_to'] = 'nullable|date|date_format:Y-m-d|after:active_from';
            }

            $v = Validator::make($request->all(), $rules);
            if ($v->fails()) {
                return ResponseBuilder::error(422, [], $v->errors()->messages());
            }

            $tenant = Tenancy::find($cabinet->tenant_id);

            $tenant_errors = array('0' => 'User not found !', '1' => 'Email already exists !');

            $user = $tenant->run(function () use ($user_id, $request, $cabinet) {
                $user = User::find($user_id);

                if (!$user) {
                    return 0;
                }

                if ($request->has('email')) {
                    if ($user->email != $request->email) {
                        $searchExistEmail = User::where('email', $request->email)->first();
                        if ($searchExistEmail) {
                            return 1;
                        }
                    }
                }

                $user->update($request->all());
                if ($user->save()) {
                    if ($request->has('parents')) {
                        $parents = $request->parents;
                        $user->assignParents($parents);
                    }

                    if ($request->has('roles')) {
                        $user->syncRoles($request->roles);
                    }

                    if ($request->has('specialities')) {
                        UserSpecialities::where('doctor_id', $user->id)->delete();
                        ConfigCustomCareAct::where('doctor_id', $user->id)
                            ->where('source', 'central')
                            ->delete();
                        $central_doctor = CentralDoctor::where('tenant_doctor_id', $user->id)->first();
                        if ($central_doctor) {
                            CentralDoctorSpecialitie::where('central_doctor_id', $central_doctor->id)->delete();
                        }

                        foreach ($request->specialities as $speciality_id) {
                            if (!IsNullOrEmptyString($speciality_id)) {
                                UserSpecialities::create([
                                    'speciality_id' => $speciality_id,
                                    'doctor_id' => $user->id,
                                ]);
                            }
                        }
                    }
                    $central_doctor = CentralDoctor::where('tenant_doctor_id', $user->id)->first();
                    if ($central_doctor) {
                        $data = [
                            "name" => $request->last_name . " " . $request->first_name,
                            "phone" => $request->booking_mobile != "" ? $request->booking_mobile : $central_doctor->phone,
                            "address" => $request->address != "" ? $request->address : $central_doctor->address,
                            "email" => $request->email != "" ? $request->email : $central_doctor->email,
                            "booking_email" => $request->booking_email != "" ? $request->booking_email : $central_doctor->booking_email,
                            "position" => $request->position != "" ? $request->position : $central_doctor->position,
                            "office_location" => $request->office_location,
                        ];
                        $central_doctor->update($data);
                    }
                }
                return $this->userToArray($user, $cabinet);
            });

            if (is_integer($user) && ($user === 0 || $user == 1)) {
                return ResponseBuilder::asError(404)->withMessage($tenant_errors[$user])->build();
            }

            return ResponseBuilder::success($user);
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{id}/users/{user_id}/forms/{form_id}",
     *   summary="Update a cabinet user form and its copy.",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Cabinet id"
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *     @OA\Parameter(
     *         name="form_id",
     *         in="path",
     *         required=true,
     *         description="Form id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Form object",
     *         @OA\JsonContent(ref="#/components/schemas/FormRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function updateUserForm($id, $user_id, $form_id, Request $request)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {
            $rules = [
                'name' => 'string',
                'json' => 'json',
                'active' => 'boolean',
            ];

            $v = Validator::make($request->all(), $rules);
            if ($v->fails()) {
                return ResponseBuilder::error(422, [], $v->errors()->messages());
            }

            $form = Form::find($form_id);
            if (!$form) {
                return ResponseBuilder::asError(404)->withMessage('Form not found')->build();
            }

            $form->update($request->all());
            $newForm = Form::find($form_id);

            $tenant = Tenancy::find($cabinet->tenant_id);
            $user = $tenant->run(function () use ($user_id, $newForm) {
                $user = User::find($user_id);
                $user->form = $newForm->toArray();
                $user->save();
                return $user;
            });

            return ResponseBuilder::success($this->userToArray($user, $cabinet));
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * @OA\Patch(
     *   path="/api/backoffice/cabinets/{id}/users/{user_id}/activate",
     *   summary="Activate User of a Cabinet",
     *   description="activated users can access the app.",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Cabinet id"
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function activateUser($id, $user_id)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {

            $tenant = Tenancy::find($cabinet->tenant_id);
            $user = $tenant->run(function ($tenant) use ($user_id) {
                $user = User::find($user_id);
                if ($user) {
                    return $user;
                }
            });

            if ($user) {
                if ($user->active) {
                    return ResponseBuilder::asSuccess(200)->withMessage('user is already activated successfully')->build();
                } else {
                    $user->toggleActivate(true);
                    return ResponseBuilder::asSuccess(200)->withMessage('user has been activated successfully')->build();
                }
            } else {
                return ResponseBuilder::asError(404)->withMessage('user not found')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * @OA\Patch(
     *   path="/api/backoffice/cabinets/{id}/users/{user_id}/deactivate",
     *   summary="Deactivate User of a Cabinet",
     *   description="deactivated users can not access the app.",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Cabinet id"
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function deactivateUser($id, $user_id)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {

            $tenant = Tenancy::find($cabinet->tenant_id);
            $user = $tenant->run(function ($tenant) use ($user_id) {
                $user = User::find($user_id);
                if ($user) {
                    return $user;
                }
            });

            if ($user) {
                if ($user->active) {
                    $user->toggleActivate(false);
                    return ResponseBuilder::asSuccess(200)->withMessage('user has been deactivated successfully')->build();
                } else {
                    return ResponseBuilder::asSuccess(200)->withMessage('user is already deactivated successfully')->build();
                }
            } else {
                return ResponseBuilder::asError(404)->withMessage('user not found')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     * Transform the form into an array.
     *
     * @param  Form  $form
     * @return array
     */
    public function formToArray(Form $form)
    {
        return [
            'id' => $form->id,
            'name' => $form->name,
            'json' => $form->json,
            'mockup' => $form->mockup,
            'active' => $form->active,
        ];
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/cabinets/{id}",
     *   summary="Delete Cabinet",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Cabinet id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function destroy(Request $request, $id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
        $tenant = Tenancy::find($cabinet->tenant_id);
        if ($tenant) {
            if (env('APP_ENV') != 'local') {

                if ($this->deleteDNSRecord($tenant->get('dns_record_id'))) {

                    $tenant->removeDomains($cabinet->domain)->save();
                    $tenant->softDelete();
                    $cabinet->delete();
                } else {
                    return ResponseBuilder::asError(404)->withMessage('cant_delete_dns_record')->build();
                }
            } else {
                $tenant->softDelete();
                $cabinet->delete();
            }
        }


        return ResponseBuilder::success();
    }


    /**
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/roles",
     *   summary="Get cabinet roles",
     *   tags={"BACKOFFICE"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}})
     *
     * @param  Request  $request
     */
    public function getRoles($id)
    {
        $cabinet = Cabinet::find($id);
        if ($cabinet) {

            $tenant = Tenancy::find($cabinet->tenant_id);
            $roles = $tenant->run(function ($tenant) {
                return $roles = Role::orderBy('created_at', 'asc')
                    ->get()->toArray();
            });


            return ResponseBuilder::success($roles);
        } else {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/offers/subcriptionpacks",
     *   tags={"BACKOFFICE"},
     *   summary="Get current subscription packs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     */
    public function subscriptionsPacks(Request $request, $id)
    {

        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $cabinet = Cabinet::find($id);

        $subscriptionPacks = SubscriptionPack::where([
            ['cabinet_id', $cabinet->id],
        ])->paginate($offset);

        if ($subscriptionPacks) {

            $data = [];
            foreach ($subscriptionPacks as $subscriptionPack) {
                $pack = Pack::where('id', $subscriptionPack->pack_id);

                if ($request->has('keyword') && $request->filled('keyword')) {
                    $pack = $pack->where(
                        DB::raw("CONCAT(name, ' ', price, ' ', duration)"),
                        'ILIKE',
                        "%" . $request->keyword . "%"
                    );
                }
                $pack = $pack->first();
                if ($pack) {
                    $data[] = $this->subscriptionPackToArray($subscriptionPack, $pack);
                }
            }

            $listSubscriptionPacks = $subscriptionPacks->toArray();
            $listSubscriptionPacks['data'] = $data;
            $listSubscriptionPacks['total'] = count($data);
            $success = array_merge($listSubscriptionPacks, ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::success($success);
        }

        return ResponseBuilder::asSuccess()->withMessage('You don\'t have an active subscription packs')->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function subscriptionPackToArray(SubscriptionPack $subscriptionPack, Pack $pack)
    {
        return [
            'id' => $pack->id,
            'name' => $pack->name,
            'unit' => $pack->unit,
            'pack_limit' => $subscriptionPack->pack_limit,
            'pack_object' => $pack->packObject->name,
            'start_date' => $subscriptionPack->start_date,
            'end_date' => $subscriptionPack->end_date,
            'price' => $subscriptionPack->price,
            'created_at' => $subscriptionPack->created_at->timestamp,
        ];
    }

    public function getSubscriptionStats($id)
    {
        $now = Carbon::now();

        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['cabinet_id', $id],
            ['isActive', 1],
            ['start_date', '<', $current_timestamp],
        ]);

        $sms_booking = $subscription ? $subscription->nbr_sms_booking : 0;

        $data = [
            'nbr_patients' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_minutes_teleconsultation' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_users' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_storage_size' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_sms' => [
                'count' => 0,
                'limit' => 0
            ],
        ];

        if ($subscription) {
            $offer = $subscription->offer;
            if ($subscription->start_date < $now->timestamp) {
                $data = [
                    'nbr_patients' => [
                        'count' => $subscription->nbr_patients,
                        'limit' => $offer->nbr_patients
                    ],
                    'nbr_minutes_teleconsultation' => [
                        'count' => is_null($subscription->nbr_minutes_teleconsultation) ? 0 : $subscription->nbr_minutes_teleconsultation,
                        'limit' => is_null($offer->nbr_minutes_teleconsultation) ? 0 : $offer->nbr_minutes_teleconsultation
                    ],
                    'nbr_users' => [
                        'count' => $subscription->nbr_users,
                        'limit' => $offer->nbr_users
                    ],
                    'nbr_storage_size' => [
                        'count' => round($subscription->storage_size / 1024 / 1024 / 1024, 3),
                        'limit' => $offer->storage_size
                    ],
                    'nbr_sms' => [
                        'count' => $subscription->nbr_sms,
                        'limit' => $offer->nbr_sms
                    ],
                ];
            }
        }

        $subscriptionPacks = SubscriptionPack::where('cabinet_id', $id)->get();

        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object == 'PATIENT') {
                $data['nbr_patients']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_patients']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'TELECONSULTATION') {
                $data['nbr_minutes_teleconsultation']['count'] += is_null($subscriptionPack->pack_limit) ? 0 : $subscriptionPack->pack_limit;
                $data['nbr_minutes_teleconsultation']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'USER') {
                $data['nbr_users']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_users']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'STORAGE') {
                $data['nbr_storage_size']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_storage_size']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'SMS') {
                $data['nbr_sms']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_sms']['limit'] += $subscriptionPack->pack->pack_limit;
            }
        }

        $stats = [
            'min_consultation' => [
                'used' => count($data) > 0 ? $data['nbr_minutes_teleconsultation']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_minutes_teleconsultation']['limit'] : 0,
            ],
            'patients' => [
                'used' => count($data) > 0 ? $data['nbr_patients']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_patients']['limit'] : 0,
            ],
            'users' => [
                'used' => count($data) > 0 ? $data['nbr_users']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_users']['limit'] : 0,
            ],
            'storage' => [
                'used' => count($data) > 0 ? $data['nbr_storage_size']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_storage_size']['limit'] : 0,
            ],
            'sms' => [
                'used' => count($data) > 0 ? $data['nbr_sms']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_sms']['limit'] : 0,
            ],
            //sms booking count
            'sms_booking' => [
                'used' => $sms_booking,
            ],
        ];


        return ResponseBuilder::success($stats);
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/online-appointments",
     *   summary="get global book online Appointments Agenda with pagination",
     *   tags={"BACKOFFICE"},
     *      @OA\Parameter(
     *          name="cabinet_id",
     *          in="query",
     *          required=true,
     *          description="cabinet id"
     *      ),
     *    @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=false,
     *         description="doctor id"
     *     ),
     *   @OA\Parameter(
     *         name="status",
     *         in="query",
     *         required=false,
     *         description="canceled,planned,expired,pending default pending"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getGlobalBookOnlineAppointments(
        Request $request,
        int $id
    ): \Symfony\Component\HttpFoundation\Response {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $doctor_id = $request->query('doctor_id', 'all');
        $status = $request->query('status', 'all');

        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $rules = [
            'status' => 'in:pending,canceled,planned,expired,all',
            'start_date' => 'numeric|lt:end_date',
            'end_date' => 'numeric|gt:start_date',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        checkExpiredCentralAppointmentRDVsFromCentral();

        $central_appointments = CentralAppointment::orderBy($order_by, $order)->whereHas('doctor',
            function ($query) use ($cabinet) {
                $query->where('tenant_id', $cabinet->tenant_id);
            });

        if ($status !== 'all') {
            $central_appointments = $central_appointments->where('status', $status);
        }

        if ($doctor_id !== 'all') {
            $central_appointments = $central_appointments->where('central_doctor_id', $doctor_id);
        }

        $list_central_appointments = $central_appointments->paginate($offset, ['*'], 'page', $page);
        foreach ($list_central_appointments as $key => $central_appointment) {
            $list_central_appointments[$key] = [
                'id' => $central_appointment->id,
                'patient' => ($central_appointment->patient->first_name ?? "") . ' ' . ($central_appointment->patient->last_name ?? ""),
                'another_person' => $central_appointment->is_booked_for_other ? ($central_appointment->other_first_name ?? "") . ' ' . ($central_appointment->other_last_name ?? "") : null,
                'is_booked_for_other' => $central_appointment->is_booked_for_other,
                'other_family_relations' => $central_appointment->is_booked_for_other ? $central_appointment->other_family_relations : null,
                'gender' => $central_appointment->patient->gender,
                'phone' => $central_appointment->patient->mobile,
                'type' => $central_appointment->type_appointment_label,
                'doctor' => $central_appointment->doctor->tenant_doctor_id ? $central_appointment->doctor->name : "",
                'start_date' => $central_appointment->start_date,
                'end_date' => $central_appointment->end_date,
                'status' => $central_appointment->status,
                'cancellation_reason' => $central_appointment->reason_for_delete,
            ];
        }
        $data = array_merge($list_central_appointments->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/online-doctors",
     *   summary="get online doctors",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="cabinet_id",
     *         in="query",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getCentralDoctors(Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $central_doctors = CentralDoctor::orderBy($order_by, $order)->select('id', 'name',
            'tenant_id')->where('tenant_id', $cabinet->tenant_id);

        $list_central_doctors = $central_doctors->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($list_central_doctors->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/update-cgu-date",
     *   summary="update cgu cabinet",
     *   tags={"BACKOFFICE"},
     *
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */

    public function updateCguDate($id, Request $request)
    {
        $cabinet = Cabinet::find($id);

        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $cabinet->cgu_old_date = $cabinet->cgu_date;
        $cabinet->cgu_date = null;
        $cabinet->save();

        return ResponseBuilder::success($this->toArray($cabinet));
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinet/{id}/profile-visits",
     *   summary="Get totat profile visits",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function profileVisits(Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        $cabinet = Cabinet::find($id);

        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $total = BookingActivityCount::whereHas('doctor', function ($query) use ($cabinet) {
            $query->where('tenant_id', $cabinet->tenant_id);
        })->where("parameter", "VISIT_DOCTOR_PAGE")
            ->sum("count");

        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $total ?? 0
        ])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinet/{id}/phone-calls",
     *   summary="Get totat phone calls",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function phoneCalls(Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        $cabinet = Cabinet::find($id);

        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $total = BookingActivityCount::whereHas('doctor', function ($query) use ($cabinet) {
            $query->where('tenant_id', $cabinet->tenant_id);
        })->where("parameter", "CLICK_PHONE_BUTTON")
            ->sum('count');

        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $total ?? 0
        ])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{cabinet_id}/config/appointments/types/{user_id}",
     *   summary="list tenant Agenda Types",
     *   tags={"Type", "Settings"},
     *
     *   @OA\Parameter(
     *       name="cabinet_id",
     *       in="path",
     *       required=true,
     *       description="cabinet id"
     *   ),
     *    @OA\Parameter(
     *       name="user_id",
     *       in="path",
     *       required=true,
     *       description="user id"
     *   ),
     *   @OA\RequestBody(
     *       required=true,
     *       description="Type Agenda object",
     *       @OA\JsonContent(ref="#/components/schemas/AppointmentTypeRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     */
    public function getTenantAppointmentsType($cabinet_id, $user_id, Request $request)
    {

        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($user_id, $request) {
            $offset = $request->query('offset', 10);
            $order_by = $request->query('order_by', 'created_at');
            $order = $request->query('order', 'desc');

            $user = User::find($user_id);
            if (!$user) {
                return ['error' => 'doctor_not_found', 'status' => 401];
            }

            $search_ids = [$user_id];
            $parents_ids = $user->parents->pluck('id')->toArray();

            if (!empty($parents_ids)) {
                $search_ids = array_merge($search_ids, $parents_ids);
            }

            $appointmentTypes = AppointmentType::whereIn('doctor_id', $search_ids);

            if ($request->filled("isActive")) {
                $appointmentTypes->where('isActive', $request->isActive);
            }

            if ($request->filled("isRemote")) {
                $appointmentTypes->where('isRemote', $request->isRemote);
            }

            if ($request->filled("isControle")) {
                $appointmentTypes->where('isControle', $request->isControle);
            }

            if ($request->filled("bookOnline")) {
                $appointmentTypes->where('bookOnline', $request->bookOnline);
            }

            if ($request->filled("isAtHome")) {
                $appointmentTypes->where('isAtHome', $request->isAtHome);
            }

            if ($request->filled("keyword")) {
                $keyword = strtolower($request->keyword);
                $appointmentTypes->whereRaw('LOWER(name) LIKE ?', ['%' . $keyword . '%']);
            }

            $appointmentTypes = $appointmentTypes->orderBy($order_by, $order)->paginate($offset);

            return array_merge($appointmentTypes->toArray(), [
                'order_by' => $order_by,
                'order' => $order,
            ]);
        });

        if (isset($data['error'])) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['error'])->build();
        }

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/cabinets/{cabinet_id}/config/appointments/types/{user_id}",
     *   summary="add Tenant Agenda Types",
     *   tags={"Type", "Settings"},
     *
     *   @OA\Parameter(
     *       name="cabinet_id",
     *       in="path",
     *       required=true,
     *       description="cabinet id"
     *   ),
     *  *   @OA\Parameter(
     *       name="user_id",
     *       in="path",
     *       required=true,
     *       description="user id"
     *   ),
     *   @OA\RequestBody(
     *       required=true,
     *       description="Type Agenda object",
     *       @OA\JsonContent(ref="#/components/schemas/AppointmentTypeRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     */
    public function storeTenantAppointmentsType($cabinet_id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }
        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $rules = [
            'name' => 'required|string',
            'color' => 'nullable|string',
            'price' => 'nullable|numeric',
            'duration' => 'required|integer|min:1|max:120',
            'isRemote' => 'nullable|boolean',
            'isAtHome' => 'nullable|boolean',
            'isControle' => 'nullable|boolean',
            'prepaid' => 'nullable|boolean',
            'doctor_id' => 'nullable|string|exists:users,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $data = $tenant->run(function () use ($request, $user_id) {

            $data = $request->all();
            $user = user::find($user_id);
            if (!$user) {
                return ['error' => 'doctor_not_found', 'status' => 401];
            }

            if ($user->isDoctor) {
                $data['doctor_id'] = $user->id;
            }

            $appointmentType = AppointmentType::create($data);

            if (!$appointmentType) {
                return ['error' => 'failed_to_create', 'status' => 500];
            }

            return ['data' => $appointmentType->fresh()];
        });

        if (isset($data['error'])) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['error'])->build();
        }

        return ResponseBuilder::success($this->formatAppointmentType($data['data']));
    }

    protected function formatAppointmentType(AppointmentType $appointmentType)
    {
        return [
            'id' => $appointmentType->id,
            'name' => $appointmentType->name,
            'color' => $appointmentType->color,
            'price' => $appointmentType->price,
            'duration' => $appointmentType->duration,
            'isRemote' => $appointmentType->isRemote,
            'isAtHome' => $appointmentType->isAtHome,
            'isControle' => $appointmentType->isControle,
            'prepaid' => $appointmentType->prepaid,
            'doctor_id' => $appointmentType->doctor_id,
            'created_at' => $appointmentType->created_at,
            'updated_at' => $appointmentType->updated_at,
        ];
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/cabinets/{cabinet_id}/config/appointments/types/{user_id}/{id}",
     *   summary="Update Tenant Agenda Types",
     *   tags={"Type", "Settings"},
     *
     *   @OA\Parameter(
     *       name="cabinet_id",
     *       in="path",
     *       required=true,
     *       description="cabinet id"
     *   ),
     *  *   @OA\Parameter(
     *       name="user_id",
     *       in="path",
     *       required=true,
     *       description="user id"
     *   ),
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="appointment type id"
     *   ),
     *   @OA\RequestBody(
     *       required=true,
     *       description="Type Agenda object",
     *       @OA\JsonContent(ref="#/components/schemas/AppointmentTypeRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     */
    public function updateTenantAppointmentsType($cabinet_id, $user_id, $id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $rules = [
            'name' => 'string',
            'color' => 'string',
            'price' => 'numeric',
            'duration' => 'integer|min:1|max:120',
            'isRemote' => 'boolean',
            'isAtHome' => 'boolean',
            'isControle' => 'boolean',
            'prepaid' => 'boolean',
            'isActive' => 'boolean',
            'doctor_id' => 'string|exists:users,id'
        ];

        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $data = $tenant->run(function () use ($id, $request, $user_id) {
            $appointmentType = AppointmentType::find($id);
            $user = user::find($user_id);
            if (!$user) {
                return ['error' => 'doctor_not_found', 'status' => 401];
            }
            if (!$appointmentType) {
                return ['error' => 'appointmentType_not_found', 'status' => 404];
            }

            $data = $request->all();

            if ($user->isDoctor) {
                $data['doctor_id'] = $user->id;
            }

            $appointmentType->update($data);
            return ['data' => $appointmentType->fresh()];
        });

        if (isset($data['error'])) {
            return ResponseBuilder::asError($data['status'])->withMessage($data['error'])->build();
        }

        return ResponseBuilder::success($data['data']);
    }

    /**
     * list an allowance for a specific cabinet
     *
     * @OA\Get(
     *   path="/api/tenant/cabinets/{cabinet_id}/allowances/",
     *   summary="list a specific allowance",
     *   tags={"Allowances", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Allowance not found")
     * )
     * @param  Request  $request
     * @param  int  $cabinet_id
     * @param  int  $id
     * @return JsonResponse
     */
    public function listTenantAllowance($cabinet_id, Request $request)
    {

        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request) {
            $offset = $request->query('offset', 10);
            $page = $request->query('page', 1);
            $order_by = $request->query('order_by', 'created_at');
            $order = $request->query('order', 'desc');
            $allowances = Allowance::orderBy($order_by, $order);

            if ($request->has('keyword')) {
                $allowances = $allowances->where(
                    DB::raw("CONCAT(name, ' ', price)"),
                    'ILIKE',
                    "%" . $request->keyword . "%"
                );
            }

            $listAllowances = $allowances->paginate($offset, ['*'], 'page', $page);
            foreach ($listAllowances as $key => $allowance) {
                $listAllowances[$key] = $this->toAllowanceArray($allowance);
            }

            $data = $listAllowances->toArray();
            $data['order_by'] = $order_by;
            $data['order'] = $order;

            return $data;

        });

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    protected function toAllowanceArray(Allowance $allowance)
    {
        return [
            'id' => $allowance->id,
            'name' => $allowance->name,
            'price' => $allowance->price,
            'active' => $allowance->active,
            'created_at' => $allowance->created_at,
            'updated_at' => $allowance->updated_at,
        ];
    }

    /**
     *
     * @OA\POST(
     *   path="/api/tenant/cabinets/{cabinet_id}/allowances",
     *   summary="create an allowance",
     *   tags={"Allowances", "Settings"},
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *  *   @OA\Response(
     *     response=404,
     *     description="Cabinet not found"
     *   ),
     *   @OA\Response(
     *     response=401,
     *     description="Unauthorized"
     *   )
     * )
     */
    public function storeTenantAllowance($cabinet_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request) {
            $rules = [
                'name' => 'required|string|unique:allowances,name,NULL,id,deleted_at,NULL',
                'price' => 'required|numeric|min:0',
                'active' => 'boolean'
            ];

            $v = Validator::make($request->all(), $rules);
            if ($v->fails()) {
                return ['error' => 'validation_error', 'status' => 422, 'messages' => $v->errors()->messages()];
            }

            $allowance = new Allowance();
            $allowance->name = $request->get('name');
            $allowance->price = round($request->get('price'), 2);
            if ($request->has('active')) {
                $allowance->active = $request->get('active');
            }
            $allowance->save();

            if (!$allowance) {
                return ['error' => 'failed_to_create', 'status' => 500];
            }

            return ['data' => $allowance->fresh()];
        });

        if (isset($data['error'])) {
            if ($data['status'] === 422) {
                return ResponseBuilder::error(422, [], $data['messages']);
            }

            return ResponseBuilder::asError($data['status'])->withMessage($data['error'])->build();
        }

        return ResponseBuilder::success($this->toAllowanceArray($data['data']));
    }

    /**
     * Update an allowance for a specific cabinet
     *
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{cabinet_id}/allowances/{id}",
     *   summary="Update an existing allowance",
     *   tags={"Allowances", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="id",
     *     in="path",
     *     required=true,
     *     description="The ID of the allowance to update",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       @OA\Property(property="name", type="string", example="Transport"),
     *       @OA\Property(property="price", type="number", format="float", example=150.00),
     *       @OA\Property(property="active", type="boolean", example=true)
     *     )
     *   ),
     *
     *   @OA\Response(response=200, description="Allowance updated successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or Allowance not found")
     * )
     *
     * @param  int  $cabinet_id
     * @param  int  $id
     * @param  Request  $request
     * @return JsonResponse
     */

    public function updateTenantAllowance($cabinet_id, $id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request, $id) {
            $allowance = Allowance::find($id);
            if (!$allowance) {
                return ['error' => 'Allowance not found', 'status' => 404];
            }

            $rules = [
                'price' => 'numeric',
                'active' => 'boolean'
            ];

            if ($request->has('name') && $allowance->name !== $request->get('name')) {
                $rules['name'] = 'string|unique:allowances,name,' . $id . ',id,deleted_at,NULL';
            }

            $v = Validator::make($request->all(), $rules);
            if ($v->fails()) {
                return ['error' => 'validation_error', 'status' => 422, 'messages' => $v->errors()->messages()];
            }

            $allowance->fill($request->all());
            $allowance->save();

            return ['data' => $allowance->fresh()];
        });

        if (isset($data['error'])) {
            if ($data['status'] === 422) {
                return ResponseBuilder::error(422, [], $data['messages']);
            }

            return ResponseBuilder::asError($data['status'])->withMessage($data['error'])->build();
        }

        return ResponseBuilder::success($this->toAllowanceArray($data['data']));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/cabinets/{cabinet_id}/allowances/{id}",
     *   summary="Delete an allowance",
     *   tags={"Allowances", "Settings"},
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="allowance_id",
     *     in="path",
     *     required=true,
     *     description="allowance id",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(response=200, description="Allowance updated successfully"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or Allowance not found")
     * )
     * )
     */

    public function deleteTenantAllowance($cabinet_id, $id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $result = $tenant->run(function () use ($id) {
            $allowance = Allowance::find($id);
            if (!$allowance) {
                return ['error' => 'Allowance not found', 'status' => 404];
            }

            $allowance->delete();

            return ['deleted' => true];
        });

        if (isset($result['error'])) {
            return ResponseBuilder::asError($result['status'])->withMessage($result['error'])->build();
        }

        return ResponseBuilder::success();
    }

    /**
     * Get the enabled SMS time for a specific doctor in a cabinet
     *
     * @OA\Get(
     *   path="cabinets/{cabinet_id}/config/{user_id}/sms-time",
     *   summary="Get SMS time configuration",
     *   tags={"SMS", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the doctor",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */

    public function getSmsTimeConfig($cabinet_id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($user_id) {

            $user = user::find($user_id);

            if (!$user) {
                return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
            }

            if (!$user->isDoctor) {
                return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
            }

            return [
                'show_cancel_time' => $user->show_cancel_time ?? true,
                'show_reminder_time' => $user->show_reminder_time ?? true,
            ];
        });

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     * update the enabled SMS time for a specific doctor in a cabinet
     *
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{cabinet_id}/config/{user_id}/sms-time",
     *   summary="update SMS time configuration",
     *   tags={"SMS", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the doctor",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */
    public function updateSmsTimeConfig($cabinet_id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $response = $tenant->run(function () use ($request, $user_id) {
            $user = user::find($user_id);

            if (!$user) {
                return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
            }

            if (!$user->isDoctor) {
                return ResponseBuilder::asError(403)->withMessage('not_a_doctor')->build();
            }

            $rules = [
                'show_cancel_time' => 'required|boolean',
                'show_reminder_time' => 'required|boolean',
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return ResponseBuilder::asError(422)->withData($validator->errors()->messages())->build();
            }

            $user->show_cancel_time = $request->boolean('show_cancel_time');
            $user->show_reminder_time = $request->boolean('show_reminder_time');
            $user->save();

            return ResponseBuilder::asSuccess(200)->withMessage('sms_time_config_updated')->build();
        });
        return $response;
    }

    /**
     * Get the enabled SMS languages for a specific doctor in a cabinet
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/config/{user_id}/sms-languages",
     *   summary="Get SMS languages configuration",
     *   tags={"SMS", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the doctor",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */
    public function getSmsLanguages($cabinet_id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($user_id) {
            $user = user::find($user_id);

            if (!$user) {
                return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
            }

            if (!$user->isDoctor) {
                return ResponseBuilder::asError(403)->withMessage('not_a_doctor')->build();
            }

            return [
                'ar' => $user->is_sms_ar ?? false,
                'fr' => $user->is_sms_fr ?? false,
            ];
        });

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     * update the enabled SMS languages for a specific doctor in a cabinet
     *
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{id}/config/{user_id}/sms-languages",
     *   summary="update SMS languages configuration",
     *   tags={"SMS", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the doctor",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */
    public function updateSmsLanguages($cabinet_id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $response = $tenant->run(function () use ($request, $user_id) {
            $user = user::find($user_id);

            if (!$user) {
                return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
            }

            if (!$user->isDoctor) {
                return ResponseBuilder::asError(403)->withMessage('not_a_doctor')->build();
            }
            $rules = [
                'ar' => 'required|boolean',
                'fr' => 'required|boolean',
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return ResponseBuilder::asError(422)->withData($validator->errors()->messages())->build();
            }

            $user->is_sms_ar = $request->ar;
            $user->is_sms_fr = $request->fr;
            $user->save();

            return ResponseBuilder::asSuccess(200)->withMessage('sms_time_config_updated')->build();
        });
        return $response;

    }

    /**
     * Get the enabled CareTraitments time for a specific doctor in a cabinet
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{cabinet_id}/config/{user_id}/cars-acts",
     *   summary="Get CareTraitments configuration",
     *   tags={"CareTraitments", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the doctor",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */
    public function listCareTraitments(Request $request, $cabinet_id, $user_id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request, $user_id) {
            $offset = $request->query('offset', 10);
            $order_by = $request->query('order_by', 'created_at');
            $order = $request->query('order', 'asc');
            $page = $request->query('page', 1);

            $user = User::find($user_id);
            if (!$user) {
                return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
            }

            $specialities_ids = UserSpecialities::where('doctor_id', $user->id)->pluck('speciality_id');
            $careActs = CareAct::whereIn('speciality_id', $specialities_ids)
                ->orderBy($order_by, $order);

            if ($request->filled('keyword')) {
                $careActs = $careActs->where(
                    DB::raw("CONCAT(name, ' ', code)"),
                    'ILIKE',
                    $request->keyword . "%"
                );
            }

            $careActs = $careActs->get()->toArray();

            foreach ($careActs as $key => $careAct) {
                $careActs[$key]['id_order'] = $careAct['id'] . "-central";
                $careActs[$key]['source'] = 'central';
            }

            //$paginated = collect($careActs)->forPage($page, $offset)->values();
            $allCareActs = $this->paginate($careActs, $offset, $page);
            $data = array_merge($allCareActs->toArray(), ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::asSuccess()->withData($data)->build();
        });

        return $data;
    }

}
