<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class CreateDefaultRolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \Illuminate\Support\Facades\Auth::shouldUse('api');

        $permissionsRole=Permission::where('name','like','role-%')->get();
        $permissionsUser=Permission::where('name','like','user-%')->get();
        $permissionsRDV=Permission::where('name','like','rdv-%')->get();
        $permissionsPatient=Permission::where('name','like','patient-%')->get();
        $permissionsConsultation=Permission::where('name','like','consultation-%')->get();
        $permissionsAbonnement=Permission::where('name','like','abonnement-%')->get();
        $permissionsSetting=Permission::where('name','like','setting-%')->get();
        $permissionsHonoraire=Permission::where('name','like','honoraire-%')->get();
        $permissionsDdr=Permission::where('name','like','ddr-%')->get();
        $permissionsPregnancy=Permission::where('name','like','pregnancy-%')->get();

        /**
         * Creation de Role Medecin
         * Tous autorisé sauf gestions d'abonnement
         */

        $roleMedecin = Role::create(['name' => 'MEDECIN', 'isDoctor' => 1]);
        //$roleMedecin->givePermissionTo($permissionsRole);
        //$roleMedecin->givePermissionTo($permissionsUser);
        $roleMedecin->givePermissionTo($permissionsRDV);
        $roleMedecin->givePermissionTo($permissionsPatient);
        $roleMedecin->givePermissionTo($permissionsConsultation);
        $roleMedecin->givePermissionTo($permissionsSetting);
        $roleMedecin->givePermissionTo($permissionsHonoraire);
        $roleMedecin->givePermissionTo($permissionsDdr);
        $roleMedecin->givePermissionTo($permissionsPregnancy);
        $roleMedecin->save();


        /**
         * Creation de Role Medecin Remplaçant
         * Tous autorisé sauf gestions d'abonnement ,gestions des parametres ,gestions des utilisateurs et des gestions des roles
         */

        $roleMedecinRemplacant = Role::create(['name' => 'MEDECIN_REMPLACANT', 'isDoctor' => 1]);
        $roleMedecinRemplacant->givePermissionTo($permissionsRDV);
        $roleMedecinRemplacant->givePermissionTo($permissionsPatient);
        $roleMedecinRemplacant->givePermissionTo($permissionsConsultation);
        $roleMedecinRemplacant->givePermissionTo($permissionsHonoraire);
        $roleMedecinRemplacant->givePermissionTo($permissionsDdr);
        $roleMedecinRemplacant->givePermissionTo($permissionsPregnancy);
        $roleMedecinRemplacant->save();



        /**
         * Creation de Role Assistante
         * Tous autorisé sauf gestions d'abonnement ,gestions des parametres ,gestions des utilisateurs , des gestions des roles et la consultation
         */

        $roleAssistante = Role::create(['name' => 'ASSISTANTE']);
        $roleAssistante->givePermissionTo($permissionsRDV);
        $roleAssistante->givePermissionTo($permissionsPatient);
        $roleAssistante->givePermissionTo($permissionsHonoraire);
        $roleAssistante->save();

    }
}
