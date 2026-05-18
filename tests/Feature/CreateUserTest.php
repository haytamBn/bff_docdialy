<?php

namespace Tests\Feature;

use App\TestCase;
use App\TestTenantCase;
use App\User;
use Hash;
use Illuminate\Foundation\Testing\DatabaseMigrations;


class CreateUserTest extends TestTenantCase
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


    public function testCreateUserSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[2]
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testCreateUserWithParentSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $insert=$this->post('api/tenant/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'parents' => [1],
            'roles'=>[2]
        ]);

        $insert->assertJson([
            'success' => true,
        ])->assertStatus(200);

        $insert->assertJsonStructure([
            'data' => [ 'parents' => ['*' => ['id'] ] ]
        ]);

    }


    public function testCreateUserReturnsValidationError()
    {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test@email.com',
            'password' => '123456',
            'gender' => 'male'
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);

    }

}
