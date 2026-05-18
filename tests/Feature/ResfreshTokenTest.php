<?php

namespace Tests\Feature;

use App\TestTenantCase;
use App\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class ResfreshTokenTest extends TestTenantCase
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

    public function testRefresh()
    {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->post('api/tenant/auth/refresh', [], [
            'Authorization' => 'Bearer ' . $token
        ])->assertJsonStructure([
            'data' => [
                'status',
                'token',
                'expires_in'
            ]

        ])->isOk();
    }


    public function testRefreshWithError()
    {
        $response = $this->post('api/auth/refresh', [], [
            'Authorization' => 'Bearer Wrong'
        ]);

        $response->assertStatus(404);
    }

}
