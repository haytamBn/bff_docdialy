<?php

namespace Tests\Feature;

use App\TestTenantCase;
use App\User;
use Carbon\Carbon;
use Config;
use DB;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class ResetPasswordTest extends TestTenantCase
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

        DB::table('password_resets')->insert([
            'email' => 'test@email.com',
            'token' => 'my_super_secret_code',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now()
        ]);

    }


    public function testResetSuccessfully()
    {
        $this->post('api/tenant/auth/reset', [
            'token' => 'my_super_secret_code',
            'password' => 'mynewpass',
            'password_confirmation' => 'mynewpass'
        ])->assertJson([
            'success' => true
        ])->isOk();
    }


    public function testResetReturnsProcessError()
    {
        $this->post('api/tenant/auth/reset', [
            'token' => 'this_code_is_invalid',
            'password' => 'mynewpass',
            'password_confirmation' => 'mynewpass'
        ])->assertJson([
            'success' => false,
            'code' => 404
        ])->assertStatus(400);
    }

    public function testResetReturnsValidationError()
    {
        $this->post('api/tenant/auth/reset', [
            'token' => 'my_super_secret_code',
        ])->assertJson([
            'success' => false,
            'code' => 422
        ])->assertStatus(400);
    }
}
