<?php

namespace Tests\Feature;

use App\TestCase;
use App\TestTenantCase;
use App\User;
use Hash;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class LogoutTest extends TestTenantCase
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

    public function testLogout()
    {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];
        $this->post('api/tenant/auth/logout?token=' . $token, [], [])->assertStatus(200);
        $this->post('api/tenant/auth/logout?token=' . $token, [], [])->assertStatus(401);
    }
}
