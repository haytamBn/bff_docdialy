<?php

namespace Tests\Feature;

use App\TestCase;
use App\TestTenantCase;
use App\Patient;
use App\User;
use Hash;
use Illuminate\Foundation\Testing\DatabaseMigrations;


class CreatePatientTest extends TestTenantCase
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
  }


  public function testCreatePatientSuccessfully()
  {

    $response = $this->post('api/tenant/auth/login', [
      'email' => 'test@email.com',
      'password' => '123456'
    ]);

    $response->assertStatus(200);

    $responseJSON = json_decode($response->getContent(), true);
    $data = $responseJSON['data'];
    $token = $data['token'];


    $this->post('api/tenant/patients?token=' . $token, [
      'last_name' => 'Test',
      'first_name' => 'Test',
      'email' => 'test@email.com',
      'civility' => 'male',
      'cin' => 'AB12345',
      'mobile' => '0612345678'
    ])->assertJson([
      'success' => true
    ])->assertStatus(200);
  }


  public function testCreatePatientWithContactSuccessfully()
  {

    $response = $this->post('api/tenant/auth/login', [
      'email' => 'test@email.com',
      'password' => '123456'
    ]);

    $response->assertStatus(200);

    $responseJSON = json_decode($response->getContent(), true);
    $data = $responseJSON['data'];
    $token = $data['token'];


    $insert = $this->post('api/tenant/patients?token=' . $token, [
      'last_name' => 'Test',
      'first_name' => 'Test',
      'email' => 'test@email.com',
      'civility' => 'male',
      'cin' => 'AB12345',
      'mobile' => '0612345678',
      'contacts' => [
        [
          'name' => "Test's contact",
          'mobile' => '0687654321',
        ]
      ],
    ]);

    $insert->assertJson([
      'success' => true,
    ])->assertStatus(200);

    // $insert->assertJsonStructure([
    // 'data' => [ 'contact' => ['*' => ['id'] ] ]
    // ]);

  }


  public function testCreatePatientReturnsValidationError()
  {
    $response = $this->post('api/tenant/auth/login', [
      'email' => 'test@email.com',
      'password' => '123456'
    ]);

    $response->assertStatus(200);

    $responseJSON = json_decode($response->getContent(), true);
    $data = $responseJSON['data'];
    $token = $data['token'];


    $this->post('api/tenant/patients?token=' . $token, [
      'last_name' => 'Test User',
      'first_name' => 'Test User',
      'civility' => 'test@email.com',
      'mobile' => '123456',
    ])->assertJson([
      'code' => 422
    ])->assertStatus(400);
  }
}
