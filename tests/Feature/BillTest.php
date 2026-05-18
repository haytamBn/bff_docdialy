<?php

namespace Tests\Feature;

use App\TestCase;
use App\TestTenantCase;
use App\Bill;
use App\BillDetail;
use App\Consultation;
use App\Allowance;
use App\Appointment;
use App\Patient;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseMigrations;


class BillTest extends TestTenantCase
{

  use DatabaseMigrations;
  protected $tenancy = true;
  protected $allowances = [];
  protected $consultation;


  public function setUp(): void
  {
    parent::setUp();

    $user = new User([
      'last_name' => 'Test',
      'first_name' => 'Test',
      'email' => 'test@email.com',
      'password' => '123456',
      'gender' => 'male'
    ]);

    $user->save();

    $user->assignRole('ADMIN');

    // create allowances
    $allowance1 = new Allowance([
        'name' => 'allowance_1',
        'price' => 100,
        'active' => true,
    ]);
    $allowance2 = new Allowance([
        'name' => 'allowance_2',
        'price' => 200,
        'active' => false,
    ]);

    $this->allowances = [
        [
            'id' => $allowance1->id,
            'price' => $allowance1->price,
        ],
        [
            'id' => $allowance2->id,
            'price' => $allowance2->price,
        ]
    ];

    $patient = new Patient([
        'first_name' => 'patient',
        'first_name' => 'test',
        'civility' => 'male',
    ]);

    $startDate = Carbon::now()->timestamp;
    $endDate = Carbon::createFromTimestamp($startDate)->addMinutes(30)->timestamp;
    $appointment = new Appointment([
        'doctor_id' => $user->id,
        'patient_id' => $patient->id,
        'type_id' => 'required',
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);

    // create consultation
    $this->consultation = new Consultation([
        'doctor_id' => $user->id,
        'patient_id' => $patient->id,
        'appointment_id' => $appointment->id,
        'data' => 'something',
    ]);
  }


  public function testCalculateBillSuccessfully()
  {

    $response = $this->post('api/tenant/auth/login', [
      'email' => 'test@email.com',
      'password' => '123456'
    ]);

    $response->assertStatus(200);

    $responseJSON = json_decode($response->getContent(), true);
    $data = $responseJSON['data'];
    $token = $data['token'];


    $this->post('api/tenant/bills/calculate?token=' . $token, [
      'consultationId' => $this->consultation->id,
      'allowances' => [
          $this->allowances[0]->id,
          $this->allowances[1]->id,
      ],
    ])->assertJson([
      'success' => true
    ])->assertStatus(200);
  }
}

