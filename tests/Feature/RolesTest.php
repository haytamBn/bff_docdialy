<?php

namespace Tests\Feature;

use App\TestTenantCase;
use App\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class RolesTest extends TestTenantCase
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


    public function testCreateRoleSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'isDoctor' => true,
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }


    public function testGetPermissionsModuleSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->get('api/tenant/permissions/users?token=' . $token)->assertJson([
            'success' => true
        ])->assertJsonStructure([
            'data' => [
                'list'
            ]
        ])->assertStatus(200);
    }


    public function testCreateRoleReturnsValidationError()
    {
        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $this->post('api/tenant/roles?token=' . $token, [
            'name' => 'Test Role',
        ])->assertJson([
            'code' => 422
        ])->assertStatus(400);

    }

    public function testRemoveRoleSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateRoleJSON=$this->post('api/tenant/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ]);
        $dataRole=$responseCreateRoleJSON['data'];
        $roleID=$dataRole['id'];

        $this->delete('api/tenant/roles/'.$roleID.'?token=' . $token)->assertJson([
            'success' => true
        ])->assertStatus(200);



    }

    public function testUpdateRoleSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateRoleJSON=$this->post('api/tenant/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ]);
        $dataRole=$responseCreateRoleJSON['data'];
        $roleID=$dataRole['id'];

        $this->patch('api/tenant/roles/'.$roleID.'?token=' . $token ,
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

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateRoleJSON=$this->post('api/tenant/roles?token=' . $token, [
            'name' => 'Test Role',
            'permission' => [1,2,3,4]
        ]);
        $dataRole=$responseCreateRoleJSON['data'];
        $roleID=$dataRole['id'];

        $this->patch('api/tenant/roles/'.$roleID.'?token=' . $token ,
            [
                'name' => 'Role updated',
            ]
        )->assertJson([
            'code' => 422,
            'success' => false
        ])->assertStatus(400);

    }


    /**
     * Assign roles to  User Successfully
     */
    public function testAssignRolesToUserSuccessfully()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/tenant/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1,2]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->patch('api/tenant/users/assign/'.$userID.'?token=' . $token,[
            'roles'=>[2]
        ])->assertJson([
            'success' => true
        ])->assertStatus(200);
    }

    /**
     * Assign roles to User return error
     */
    public function testAssignRolesToUserReturnError()
    {

        $response = $this->post('api/tenant/auth/login', [
            'email' => 'test@email.com',
            'password' => '123456'
        ]);

        $response->assertStatus(200);

        $responseJSON = json_decode($response->getContent(), true);
        $data=$responseJSON['data'];
        $token = $data['token'];


        $responseCreateUserJSON=$this->post('api/tenant/users?token=' . $token, [
            'last_name' => 'Test User',
            'first_name' => 'Test User',
            'email' => 'test.user@email.com',
            'password' => '123456',
            'gender' => 'male',
            'roles'=>[1,2]
        ]);

        $dataUser=$responseCreateUserJSON['data'];
        $userID=$dataUser['id'];

        $this->patch('api/tenant/users/assign/100?token=' . $token,[
            'roles' => [1],
        ])->assertJson([
            'code' => 404,
            'message' => 'user not found'
        ])->assertStatus(400);
    }
}
