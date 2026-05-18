<?php

namespace Tests\Feature;

use App\Models\Central\Country;
use App\TestTenantCase;
use App\Models\Central\User;
use Illuminate\Support\Facades\DB;
use TestingDatabaseSeeder;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;


class BackOfficeTest extends TestTenantCase
{
    use DatabaseMigrations;
    protected $tenancy = false;
    protected $baseUrl = 'http://localhost';

    public function setUp(): void
    {
        parent::setUp();





        $this->app->make(\Spatie\Permission\PermissionRegistrar::class)->registerPermissions();

        $user = new User([
            'last_name' => 'Test',
            'first_name' => 'Test',
            'email' => 'test@email.com',
            'password' => '123456',
            'gender' => 'male'
        ]);

        $user->save();

        $permissions = [
            ['role-list','users','list'],
            ['role-create','users','create'],
            ['role-edit','users','edit'],
            ['role-delete','users','delete'],
            ['user-list','users','list'],
            ['user-create','users','create'],
            ['user-edit','users','edit'],
            ['user-delete','users','delete'],
            ['patient-list','patients','list'],
            ['patient-create','patients','create'],
            ['patient-edit','patients','edit'],
            ['patient-delete','patients','delete'],
            ['patient-archive','patients','archive'],
            ['references-list','references','list'],
            ['references-create','references','create'],
            ['references-edit','references','edit'],
            ['references-delete','references','delete'],
            ['cabinet-list','cabinets','list'],
            ['cabinet-create','cabinets','create'],
            ['cabinet-edit','cabinets','edit'],
            ['cabinet-delete','cabinets','delete'],
            ['subscriptions-list','subscriptions','list'],
            ['subscriptions-create','subscriptions','create'],
            ['subscriptions-edit','subscriptions','edit'],
            ['subscriptions-delete','subscriptions','delete'],
            ['invoices-list','invoices','list'],
            ['invoices-create','invoices','create'],
            ['invoices-edit','invoices','edit'],
            ['invoices-delete','invoices','delete'],
            ['invoices-archive','invoices','archive'],
            ['setting-list','settings','list'],
            ['setting-create','settings','create'],
            ['setting-edit','settings','edit'],
            ['setting-delete','settings','delete']
        ];


        $role = Role::create(['name' => 'ADMIN','guard_name'=>'central-api']);
        $role->save();
        foreach ($permissions as $permission) {
            $permission=Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2],'guard_name'=>'central-api']);
            DB::table('role_has_permissions')->insert(['permission_id' => $permission->id ,'role_id' => $role->id ]);
        }


        DB::table('model_has_roles')->insert(['model_type' => 'App\Models\Central\User' ,'role_id' => $role->id ,'model_id' => $user->id ]);

    }


    public function testCreateRoleSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testGetPermissionsModuleSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->get('api/backoffice/permissions?token=' . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testGetListMedicinesSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->get('api/backoffice/medicines?token=' . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }




    public function testGetListExamsSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->get('api/backoffice/exams?token=' . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testCreateRoleReturnsValidationError()
    {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/roles?token=' . $token, [
            'name' => 'Test Role',
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);

    }


    public function testUpdateRoleSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateRoleJSON=$this->post('api/backoffice/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ]);
        $dataRole=$responseCreateRoleJSON['data'];
        $roleID=$dataRole['id'];

        $this->patch('api/backoffice/roles/'.$roleID.'?token=' . $token ,
            [
                'name' => 'Role updated',
                'permission' => [2,3,4]
            ]
        )->assertJson([
            'success' => true
        ])->assertStatus(200);

    }

    public function testUpdateRoleValidationError()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateRoleJSON=$this->post('api/backoffice/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ]);
        $dataRole=$responseCreateRoleJSON['data'];
        $roleID=$dataRole['id'];

        $this->patch('api/backoffice/roles/'.$roleID.'?token=' . $token ,
            [
                'name' => 'Role updated',
            ]
        )->assertJson([
            'code' => 422,
            'success' => false
        ])->assertStatus(400);

    }

    /**
     * Create User Successfully
     */
    public function testCreateUserSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1]
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    /**
     * Create User with returns validation error
     */
    public function testCreateUserReturnsValidationError()
    {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test@email.com',
            'password' => '123456',
            'gender' => 'male'
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);

    }


    /**
     * Update User Successfully
     */
    public function testUpdateUserSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->put('api/backoffice/users/'.$userID.'?token=' . $token,[
            'last_name' => 'User',
            'first_name' => 'Test',
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    /**
     * Update User return error
     */
    public function testUpdateUserReturnError()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->put('api/backoffice/users/100?token=' . $token,[
            'last_name' => 'User',
            'first_name' => 'Test',
        ])->assertJson([
            'code' => 404
        ])->assertStatus(400);
    }

    /**
     * Delete User Successfully
     */
    public function testRemoveUserSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->delete('api/backoffice/users/'.$userID.'?token=' . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);



    }


    /**
     * Delete User return error Harakiri
     */
    public function testRemoveUserReturnErrorHarakiri()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];



        $this->delete('api/backoffice/users/1?token=' . $token)->assertJson([
            'success' => false,
            'message' =>  'user cannot make harakiri'
        ])->assertStatus(400);



    }

    /**
     * Delete User return error User Not Found
     */
    public function testRemoveUserReturnError()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];



        $this->delete('api/backoffice/users/120?token=' . $token)->assertJson([
            'success' => false,
            'message' =>  'user not found'
        ])->assertStatus(400);



    }


    /**
     * Assign roles to  User Successfully
     */
    public function testAssignRolesToUserSuccessfully()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->patch('api/backoffice/users/assign/'.$userID.'?token=' . $token,[
            'roles'=>[1]
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    /**
     * Assign roles to User return error
     */
    public function testAssignRolesToUserReturnError()
    {

        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/backoffice/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->patch('api/backoffice/users/assign/100?token=' . $token,[
            'roles' => [1],
        ])->assertJson([
            'code' => 404,
            'message' => 'user not found'
        ])->assertStatus(400);
    }


    // public function testCreateCabinetSuccessfully()
    // {

    //     $response = $this->post('api/backoffice/auth/login', [
    //         'email' => 'test@email.com',
    //         'password' => '123456'
    //     ]);

    //     $response->assertStatus(200);

    //     $responseJSON = json_decode($response->getContent(), true);
    //     $data=$responseJSON['data'];
    //     $token = $data['token'];


    //     $this->post('api/backoffice/cabinets?token=' . $token, [
    //         'name' => 'Cabinet Test',
    //         'email' => 'cabinet@test.com',
    //         'domain' => 'cabinettest',
    //         'city_id' => 1,
    //     ])->assertJson([
    //         'success' => true
    //     ])->assertStatus(200);
    // }


    // Country unit test
    public function testCreateCountrySuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
            "active"=> false
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testCreateCountryReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> 123,
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testUpdateCountrySuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];



        $country=new Country([
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
        ]);
        $country->save();


        $this->patch("api/backoffice/country/{$country->id}?token=" . $token, [
            "name"=> "Maroc",
            "language"=> "MA",
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testUpdateCountryReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $pays = $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
        ]);
        $pays = $pays['data'];

        $this->patch("api/backoffice/country/{$pays['id']}?token=" . $token, [
            "name"=> 123,
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testUpdateCountryReturnsNotFound() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->patch("api/backoffice/country/123456?token=" . $token, [
            "name"=> 123,
        ])->assertJson([
            'code' => 404
        ])->assertStatus(400);
    }

    public function testActivateCountrySuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $pays = $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
        ]);
        $pays = $pays['data'];

        $this->put("api/backoffice/country/{$pays['id']}/activate?token=" . $token, [
            "active"=> false,
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testActivateCountryWithValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $pays = $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
        ]);
        $pays = $pays['data'];

        $this->put("api/backoffice/country/{$pays['id']}/activate?token=" . $token, [])
            ->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testActivateCountryReturnsNotFound() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->put("api/backoffice/country/123456/activate?token=" . $token, [
            "active" => true
        ])->assertJson([
            'code' => 404
        ])->assertStatus(400);
    }

    public function testGetCountryListSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->get("api/backoffice/country?token=" . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    // City unit test
    public function testCreateCitySuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $country = $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
        ]);
        $country = $country['data'];

        $this->post('api/backoffice/city?token=' . $token, [
            "name"=> "Paris",
            "country_id" => $country['id']
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testCreateCityReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/city?token=' . $token, [
            "name"=> "Paris",
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testGetCitySuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $country = $this->post('api/backoffice/country?token=' . $token, [
            "name"=> "France",
            "language"=> "FR",
            "code"=> "dunno",
            "currency"=> "dunno",
        ]);
        $country = $country['data'];

        $city = $this->post('api/backoffice/city?token=' . $token, [
            "name"=> "France",
            "country_id" => $country['id']
        ]);
        $city = $city['data'];

        $this->get("api/backoffice/country/{$city['id']}?token=" . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    //Medicine unit test

    public function testCreateMedicineSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/medicines?token=' . $token, [
            "name"=> "Doliprane",
            "dosage"=> "1000",
            "dci"=> "dci test",
            "pg"=> "pg test"
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testCreateMedicineReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/medicines?token=' . $token, [
            "dosage"=> "1000",
            "dci"=> "dci test",
            "pg"=> "pg test"
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }


    public function testUpdateMedicineSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $medicine = $this->post('api/backoffice/medicines?token=' . $token, [
            "name"=> "Doliprane",
            "dosage"=> "1000",
            "dci"=> "dci test",
            "pg"=> "pg test"
        ]);
        $medicine = $medicine['data'];

        $this->patch("api/backoffice/medicines/{$medicine['id']}?token=" . $token, [
            "name"=> "Doli",
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testUpdateMedicineReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $medicine = $this->post('api/backoffice/medicines?token=' . $token, [
            "name"=> "Doliprane",
            "dosage"=> "1000",
            "dci"=> "dci test",
            "pg"=> "pg test"
        ]);
        $medicine = $medicine['data'];

        $this->patch("api/backoffice/medicines/{$medicine['id']}?token=" . $token, [
            "name"=> 13
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    //Exam unit test

    public function testCreateExamSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/exams?token=' . $token, [
            "name"=> "exam",
            "code"=> "ex1"
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testCreateExamReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/exams?token=' . $token, [
            "code"=> "1000"
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }


    public function testUpdateExamSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $exam = $this->post('api/backoffice/exams?token=' . $token, [
            "name"=> "exam",
            "code"=> "ex1"
        ]);
        $exam = $exam['data'];

        $this->patch("api/backoffice/exams/{$exam['id']}?token=" . $token, [
            "name"=> "exam1",
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testUpdateExamReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $exam = $this->post('api/backoffice/exams?token=' . $token, [
            "name"=> "exam",
            "code"=> "ex1"
        ]);
        $exam = $exam['data'];

        $this->patch("api/backoffice/exams/{$exam['id']}?token=" . $token, [
            "code"=> 24
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testUpdateExamReturnsError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $exam = $this->post('api/backoffice/exams?token=' . $token, [
            "name"=> "exam",
            "code"=> "ex1"
        ]);
        $exam = $exam['data'];

        $this->patch("api/backoffice/exams/{$exam['id']}?token=" . $token, [
            "name" => "exam",
            "code" => "ex1",
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    // Form unit test
    public function testCreateFormSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/forms?token=' . $token, [
            "name" => "form #1",
            "json"=> "{}",
            "active"=> false
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testCreateFormReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/backoffice/forms?token=' . $token, [
            "json"=> "json",
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testUpdateFormSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $form = $this->post('api/backoffice/forms?token=' . $token, [
            "name" => "form #1",
            "json"=> "{}"
        ]);
        $form = $form['data'];

        $this->patch("api/backoffice/forms/{$form['id']}?token=" . $token, [
            "json"=> "{\"code\": \"123\"}",
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testUpdateFormReturnsValidationError() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $form = $this->post('api/backoffice/forms?token=' . $token, [
            "name" => "form #1",
            "json"=> "{}"
        ]);
        $form = $form['data'];

        $this->patch("api/backoffice/forms/{$form['id']}?token=" . $token, [
            "json"=> "OK",
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);
    }

    public function testUpdateFormReturnsNotFound() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->patch("api/backoffice/forms/123456?token=" . $token, [
            "json"=> "{}",
        ])->assertJson([
            'code' => 404
        ])->assertStatus(400);
    }

    public function testGetFormListSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->get("api/backoffice/forms?token=" . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testAssignFormToUserReturnsNotFound() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->post("api/backoffice/forms/123456/assign?token=" . $token, [
            "user_id" => 1
        ])->assertJson([
            'code' => 404
        ])->assertStatus(400);
    }

    public function testDuplicateFormSuccessfully() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $form = $this->post('api/backoffice/forms?token=' . $token, [
            "name"=> "form #1",
            "json"=> "{}"
        ]);
        $form = $form['data'];

        $this->post("api/backoffice/forms/{$form['id']}/duplicate?token=" . $token, [
            "mockup" => true
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    public function testDuplicateFormReturnsNotFound() {
        $response = $this->post('api/backoffice/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];

        $this->post("api/backoffice/forms/123456/duplicate?token=" . $token, [
            "mockup" => true
        ])->assertJson([
            'code' => 404
        ])->assertStatus(400);
    }


}
