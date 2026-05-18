<?php

namespace Tests\Feature;

use App\AppointmentType;
use App\TestTenantCase;
use App\User;
use DateTime;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class AgendaTest extends TestTenantCase
{
    use DatabaseMigrations;

    protected $tenancy = true;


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

        $appointment_types = [
            ['Consultation', '#8098EA', 0],
            ['Contrôle', '#7DECA8', 1]
        ];

        foreach ($appointment_types as $appointment_type) {
            AppointmentType::create([
                'name' => $appointment_type[0],
                'color' => $appointment_type[1],
                'isControle' => $appointment_type[2],
                'doctor_id' => $user->id,
                'price' => null,
                'duration' => 30,
            ]);
        }
    }


    public function testCreateAppointmentSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];

        $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => 1593446411,
            'end_date' => 1593447311,
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testCreateAppointmentReturnsValidationError()
    {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'start_date' => 1593446411,
            'end_date' => 1593447311,
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);

    }

    public function testgetCurrentAppointmentsSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $response = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $this->get('api/tenant/appointments/today?token=' . $token . '&doctor_id=1')->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testgetCurrentCountAppointmentsSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $response = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $this->get('api/tenant/appointments/count?token=' . $token . '&doctor_id=1')->assertJson([
            'success' => true
        ])->assertJsonStructure([
            'data' => [
                'planned',
                'waiting_room',
                'in_consultation',
                'canceled',
                'finished'
            ]
        ])->isOk();
    }

    public function testgetCountAppointmentsPerMonthSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $response = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $this->get('api/tenant/appointments/month/count?token=' . $token . '&doctor_id=1&month=07/2020')->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testDeleteAppointmentSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->delete('api/tenant/appointments/' . $dataRDV['id'] . '?token=' . $token, [
            'reason_for_delete' => 'error'
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testDeleteAppointmentWithErrorValidation()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->delete('api/tenant/appointments/' . $dataRDV['id'] . '?token=' . $token, [
            'reason_for_delete' => 'bghite'
        ])->assertJson([
            'success' => false
        ])->assertStatus(400);
    }

    public function testShowAppointmentSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->get('api/tenant/appointments/' . $dataRDV['id'] . '/show?token=' . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testUpdateAppointmentSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->put('api/tenant/appointments/' . $dataRDV['id'] . '?token=' . $token, [
            'status' => 'finished'
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testUpdateAppointmentWithErrorValidation()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->put('api/tenant/appointments/' . $dataRDV['id'] . '?token=' . $token, [
            'status' => 'encours'
        ])->assertJson([
            'success' => false
        ])->assertStatus(400);
    }

    public function testUpdateAppointmentWithNotFoundData()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->put('api/tenant/appointments/7000?token=' . $token, [
            'comment' => 'test comment'
        ])->assertJson([
            'success' => false
        ])->assertStatus(400);
    }


    public function testShowAppointmentWithNotFoundData()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data = $responseJSON['data'];
        $token = $data['token'];


        $patient = $this->post('api/tenant/patients?token=' . $token, [
            'first_name' => 'patient',
            'last_name' => 'test',
            'civility' => 'male',
        ]);
        $dataPatient = $patient['data'];


        $appointment = $this->post('api/tenant/appointments?token=' . $token, [
            'doctor_id' => 1,
            'type_id' => 1,
            'patient_id' => $dataPatient['id'],
            'start_date' => Datetime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:00:00'))->getTimestamp(),
            'end_date' => DateTime::createFromFormat('Y-m-d H:i:s', (new DateTime())->format('Y-m-d 10:30:59'))->getTimestamp(),
        ]);

        $appointment->assertStatus(200);

        $appointmentJSON = json_decode($appointment->getContent(), true);
        $dataRDV = $appointmentJSON['data'];


        $this->get('api/tenant/appointments/7000/show?token=' . $token)->assertJson([
            'success' => false
        ])->assertStatus(400);
    }
}
