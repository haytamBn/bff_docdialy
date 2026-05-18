<?php

namespace Tests\Feature;

use App\TestCase;
use App\TestTenantCase;
use App\User;
use Hash;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class LoginCentralTest extends TestTenantCase
{
    use DatabaseMigrations;
    protected $tenancy = false;
    protected $baseUrl = 'http://localhost';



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
    }

    public function testLoginSuccessfully()
    {
        $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ])->assertJson([
            'success' => true
        ])->assertJsonStructure([
            'data' => [
                'status',
                'token',
                'modules',
                'expires_in'
            ]
        ])->isOk();
    }

    public function testLoginWithReturnsWrongCredentialsError()
    {
        $this->post('api/backoffice/auth/login', [
            'email' => 'unknown@email.com',
            'password' => '123456'
        ])->assertJson([
            'success' => false
        ])->assertStatus(400);
    }

    public function testLoginWithReturnsValidationError()
    {
        $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com'
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

}
