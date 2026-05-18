<?php

namespace Tests\Feature;

use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\OfferPrice;
use App\Models\Central\Pack;
use App\Models\Central\PackObject;
use App\TestTenantCase;
use App\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class OffersTest extends TestTenantCase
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


    public function testCalculateInvoiceSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->get('api/tenant/invoices/calculate?token=' . $token, [
            'offers' => [
                ['id'=>1,'duration'=>3]
            ],
            'packs' => [
                ['id'=>1,'duration'=>1],
                ['id'=>2,'duration'=>1]

            ],
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }



    // Allowance unit tests
    public function testCreateAllowanceSuccessfully() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/allowance?token=' . $token, [
            "name"=> "Allowance #1",
            "price" => 123.45,
            "active" => false
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testCreateAllowanceReturnsValidationError() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/allowance?token=' . $token, [
            "name"=> "Allowance #1",
            "price" => "h",
            "active" => false
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testUpdateAllowanceSuccessfully() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $allowance = $this->post('api/tenant/allowance?token=' . $token, [
            "name" => "Allowance #1",
            "price" => 123.45
        ]);
        $allowance = $allowance['data'];

        $this->put("api/tenant/allowance/{$allowance['id']}?token=" . $token, [
            "name" => "Updated allowance #1",
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testUpdateAllowanceReturnsValidationError() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $allowance = $this->post('api/tenant/allowance?token=' . $token, [
            "name" => "Allowance #1",
            "price" => 123.45
        ]);
        $allowance = $allowance['data'];

        $this->put("api/tenant/allowance/{$allowance['id']}?token=" . $token, [
            "name" => 1,
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testActivateAllowanceSuccessfully() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $allowance = $this->post('api/tenant/allowance?token=' . $token, [
            "name" => "Allowance #1",
            "price" => 123.45
        ]);
        $allowance = $allowance['data'];

        $this->put("api/tenant/allowance/{$allowance['id']}/activate?token=" . $token, [
            "active" => false,
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testActivateAllowanceReturnsMissingActive() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $allowance = $this->post('api/tenant/allowance?token=' . $token, [
            "name" => "Allowance #1",
            "price" => 123.45
        ]);
        $allowance = $allowance['data'];

        $this->put("api/tenant/allowance/{$allowance['id']}/activate?token=" . $token, [])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testDeleteAllowanceSuccessfully() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $allowance = $this->post('api/tenant/allowance?token=' . $token, [
            "name" => "Allowance #1",
            "price" => 123.45
        ]);
        $allowance = $allowance['data'];

        $this->delete("api/tenant/allowance/{$allowance['id']}?token=" . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

}
