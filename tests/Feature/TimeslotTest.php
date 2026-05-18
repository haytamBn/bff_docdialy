<?php

namespace Tests\Feature;

use App\TestTenantCase;
use App\User;
use DateTime;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class TimeslotTest extends TestTenantCase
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
            'gender' => 'male',
            'isDoctor' => true
        ]);

        $user->save();

        $user->assignRole('ADMIN');
    }


    public function testCreateTimeslotSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/config/appointments/timeslot?token=' . $token, [
            'day' => 'Monday',
            'morning_start_time' => '08:30',
            'morning_end_time' => '12:30'
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }




    public function testCreateTimeSlotReturnsValidationError()
    {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/config/appointments/timeslot?token=' . $token, [
            'day' => 'Honnday',
            'morning_start_time' => '08:30',
            'morning_end_time' => '12:30'
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);

    }



    public function testDeleteTimeSlotSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $timeslot=$this->post('api/tenant/config/appointments/timeslot?token=' . $token, [
            'day' => 'Monday',
            'morning_start_time' => '08:30',
            'morning_end_time' => '12:30'
        ]);
        $dataTimeslot=$timeslot['data'];


        $this->delete('api/tenant/config/appointments/timeslot/'.$dataTimeslot['id'].'?token=' . $token,[
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testDeleteTimeslotWithErrorValidation()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->delete('api/tenant/config/appointments/timeslot/100?token=' . $token)->assertJson([
            'success' => false
        ])->assertStatus(400);


    }



    public function testUpdateTimeslotSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $timeslot=$this->post('api/tenant/config/appointments/timeslot?token=' . $token, [
            'day' => 'Monday',
            'morning_start_time' => '08:30',
            'morning_end_time' => '12:30'
        ]);
        $dataTimeslot=$timeslot['data'];



        $this->put('api/tenant/config/appointments/timeslot/'.$dataTimeslot['id'].'?token=' . $token,[
            'morning_start_time' => null
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testUpdateTimeslotWithErrorValidation()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $timeslot=$this->post('api/tenant/config/appointments/timeslot?token=' . $token, [
            'day' => 'Monday',
            'morning_start_time' => '08:30',
            'morning_end_time' => '12:30'
        ]);
        $dataTimeslot=$timeslot['data'];


        $this->put('api/tenant/config/appointments/timeslot/'.$dataTimeslot['id'].'?token=' . $token,[
            'day' => 'Honday'
        ])->assertJson([
            'success' => false
        ])->assertStatus(400);
    }

    public function testUpdateTimeslotWithNotFoundData()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->put('api/tenant/config/appointments/timeslot/7000?token=' . $token,[
            'day' => 'Monday'
        ])->assertJson([
            'success' => false
        ])->assertStatus(400);
    }

}
