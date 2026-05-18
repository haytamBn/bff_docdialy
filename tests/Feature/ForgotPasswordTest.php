<?php

namespace Tests\Feature;

use App\TestCase;
use App\TestTenantCase;
use App\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class ForgotPasswordTest extends TestTenantCase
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
    }

    public function testForgotPasswordRecoverySuccessfully()
    {
        $this->post('api/tenant/auth/recovery', [
            'email' => 'test@email.com'
        ])->assertJson([
            'success' => true
        ])->isOk();
    }

    public function testForgotPasswordRecoveryReturnsUserNotFoundError()
    {
        $this->post('api/tenant/auth/recovery', [
            'email' => 'unknown@email.com'
        ])->assertJson([
            'success' => false,
            'code' => 404
        ])->assertStatus(400);
    }

    public function testForgotPasswordRecoveryReturnsValidationErrors()
    {
        $this->post('api/tenant/auth/recovery', [
            'email' => 'i am not an email'
        ])->assertJson([
            'success' => false,
            'code' => 422
        ])->assertStatus(400);
    }



}
