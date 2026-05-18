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

class CabinetTest extends TestTenantCase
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



    // Cabinet unit tests
    public function testUpdateCabinetSuccessfully() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->put("api/tenant/cabinet?token=" . $token, [
            "name" => "cabinet modifié",
            "website" => "website #1.1",
            "fax" => "fax #1.1",
            "landline" => "landline #1.1",
            "mobile" => "mobile #1.1",
            "address" => "address #1.1"
        ])->assertJson([
            "success" => true
        ])->assertStatus(200);
    }

    public function testUpdateCabinetReturnsValidationError() {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->put("api/tenant/cabinet?token=" . $token, [
            "name" => false,
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

}
