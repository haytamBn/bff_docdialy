<?php

use Dingo\Api\Routing\Router;

/** @var Router $api */
$api = app(Router::class);

$api->version(['v2', 'v1'], function (Router $api) {
    $api->group(['prefix' => 'backoffice/auth'], function (Router $api) {
        $api->post('login', 'App\\Api\\Central\\V2\\Controllers\\LoginController@login');
        $api->post('recovery', 'App\\Api\\Central\\V2\\Controllers\\PasswordResetController@create');
        $api->post('reset', 'App\\Api\\Central\\V2\\Controllers\\PasswordResetController@reset');
        $api->post('logout', 'App\\Api\\Central\\V2\\Controllers\\LogoutController@logout');
        $api->post('refresh', 'App\\Api\\Central\\V2\\Controllers\\RefreshController@refresh');
    });


    $api->group(['prefix' => 'backoffice', 'middleware' => ['backoffice.guard:central-api', 'jwt.auth']],
        function (Router $api) {
            $api->get('protected', function () {
                return response()->json([
                    'message' => 'Access to protected resources granted! You are seeing this text as you provided the token correctly.'
                ]);
            });

            $api->get('refresh', [
                'middleware' => 'jwt.refresh',
                function () {
                    return response()->json([
                        'message' => 'By accessing this endpoint, you can refresh your access token at each request. Check out this response headers!'
                    ]);
                }
            ]);

            //permissions
            $api->get('permissions/{module}',
                'App\\Api\\Central\\V2\\Controllers\\UserController@getPermissionsModule');


            //User
            $api->post('users', 'App\\Api\\Central\\V2\\Controllers\\UserController@store');
            $api->get('users', 'App\\Api\\Central\\V2\\Controllers\\UserController@index');
            $api->get('users/{id}', 'App\\Api\\Central\\V2\\Controllers\\UserController@show');
            $api->put('users/{id}', 'App\\Api\\Central\\V2\\Controllers\\UserController@update');
            $api->patch('users/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\UserController@activate');
            $api->patch('users/{id}/deactivate', 'App\\Api\\Central\\V2\\Controllers\\UserController@deactivate');
            $api->get('users/{id}/form', 'App\\Api\\Central\\V2\\Controllers\\UserController@form');
            $api->patch('users/assign/{id}', 'App\\Api\\Central\\V2\\Controllers\\UserController@assignRoleToUser');
            $api->delete('users/{id}', 'App\\Api\\Central\\V2\\Controllers\\UserController@destroy');
            $api->get('roles', 'App\\Api\\Central\\V2\\Controllers\\RoleController@index');
            $api->post('roles', 'App\\Api\\Central\\V2\\Controllers\\RoleController@store');
            $api->patch('roles/{id}', 'App\\Api\\Central\\V2\\Controllers\\RoleController@update');
            $api->delete('roles/{id}', 'App\\Api\\Central\\V2\\Controllers\\RoleController@destroy');
            $api->get('permissions', 'App\\Api\\Central\\V2\\Controllers\\RoleController@getPermissions');
            $api->get('me', 'App\\Api\\Central\\V2\\Controllers\\UserController@me');


            //Cabinet
            $api->post('cabinets', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@store');
            $api->get('cabinets', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@listCabinets');
            $api->get('cabinets/export-excel', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@exportExcel');
            $api->patch('cabinets/{id}', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@update');
            $api->delete('cabinets/{id}', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@destroy');
            $api->put('cabinets/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@activate');
            $api->put('cabinets/{id}/is_website_visible',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@isWebsiteVisible');
            $api->get('cabinets/{id}', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@showCabinet');
            $api->get('cabinets/{id}/name', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@showCabinetName');
            $api->get('cabinets/{id}/subscription',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@showCabinetOffer');
            $api->get('cabinets/{id}/users', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@listUsers');
            $api->get('cabinets/{id}/roles-with-permissions',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getTenantRoles');
            $api->get('cabinets/{id}/permissions',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@showTenantPermissions');
            $api->post('cabinets/{id}/roles',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@createRoleWithPermissions');
            $api->put('cabinets/{id}/roles/{role_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateRolePermissions');
            $api->delete('cabinets/{id}/roles/{role_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@deleteRolePermissions');
            $api->get('cabinets/{id}/doctors', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@listDoctors');
            $api->get('cabinets/{id}/users/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@showUser');
            $api->put('cabinets/{id}/users/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateUser');
            $api->put('cabinets/{id}/users/{user_id}/forms/{form_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateUserForm');
            $api->patch('cabinets/{id}/users/{user_id}/activate',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@activateUser');
            $api->patch('cabinets/{id}/users/{user_id}/deactivate',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@deactivateUser');
            $api->get('cabinets/check_domain/{domain}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@checkDomainExists');
            $api->get('cabinets/{id}/roles', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@getRoles');
            $api->get('cabinets/{id}/offers/subscriptionpacks',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@subscriptionsPacks');
            $api->get('cabinets/{id}/users/{user_id}/appointment-types',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@appointmentTypes');
            $api->get('cabinets/{id}/online-appointments',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getGlobalBookOnlineAppointments');
            $api->get('cabinets/{id}/online-doctors',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getCentralDoctors');
            $api->put('cabinets/{id}/update-cgu-date',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateCguDate');

            //tenant cabinet userProfile
            $api->get('cabinets/{id}/users/{user_id}/profile',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@index');
            $api->put('cabinets/{id}/profiles/{profile_id}',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@update');
            $api->delete('cabinets/{id}/profiles/{profile_id}',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@delete');
            $api->get('cabinets/{cabinet_id}/profiles/{profile_id}/superspecialities',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@getSuperSpecialities');
            $api->post('cabinets/{cabinet_id}/profiles/{profile_id}/superspecialities',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@addSuperSpeciality');
            $api->delete('cabinets/{cabinet_id}/profiles/{profile_id}/superspecialities',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@deleteSuperSpecialities');
            $api->get('cabinets/{id}/profiles/{profile_id}/otherplaces',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@getOtherPlaces');
            $api->post('cabinets/{id}/profiles/{profile_id}/otherplaces',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@addOtherPlaces');
            $api->put('cabinets/{id}/profiles/{profile_id}/otherplaces/{other_place_id}',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@updateOtherPlaces');
            $api->delete('cabinets/{id}/profiles/{profile_id}/otherplaces',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@deleteOtherPlaces');
            $api->get('cabinets/{id}/profiles/{profile_id}/certifications',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@getCertifications');
            $api->post('cabinets/{id}/profiles/{profile_id}/certifications',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@addCertification');
            $api->put('cabinets/{id}/profiles/{profile_id}/certifications/{certification_id}',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@updateCertification');
            $api->delete('cabinets/{id}/profiles/{profile_id}/certifications',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@deleteCertification');
            $api->get('cabinets/{id}/profiles/{profile_id}/conventions',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@getConventions');
            $api->post('cabinets/{id}/profiles/{profile_id}/conventions',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@addConvention');
            $api->delete('cabinets/{id}/profiles/{profile_id}/conventions',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@deleteConvention');
            $api->get('profile/languages/{id}',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@listProfileLanguages');
            $api->post('cabinets/{id}/users/{user_id}/avatar',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@storeAvatar');
            $api->post('cabinets/{id}/profiles/{profile_id}/languages',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@addLanguage');
            $api->get('cabinets/{id}/profiles/{profile_id}/languages',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@getLanguages');
            $api->delete('cabinets/{id}/profiles/{profile_id}/languages',
                'App\\Api\\Central\\V2\\Controllers\\ProfileController@deleteLanguage');
            $api->get('cabinets/{id}/profiles/{profile_id}/documents',
                'App\\Api\\Central\\V2\\Controllers\\ProfileDocumentController@index');
            $api->get('cabinets/{id}/profiles/{user_id}/documents/{document_id}/download_url',
                'App\\Api\\Central\\V2\\Controllers\\ProfileDocumentController@downloadUrl');
            $api->post('cabinets/{id}/profiles/{profile_id}/documents',
                'App\\Api\\Central\\V2\\Controllers\\ProfileDocumentController@store');
            $api->get('cabinets/{id}/config/appointments/types/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getTenantAppointmentsType');
            $api->post('cabinets/{id}/config/appointments/types/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@storeTenantAppointmentsType');
            $api->put('cabinets/{id}/config/appointments/types/{user_id}/{appointment_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateTenantAppointmentsType');
            $api->delete('cabinets/{id}/profiles/{profile_id}/documents/{document_id}',
                'App\\Api\\Central\\V2\\Controllers\\ProfileDocumentController@destroy');
            $api->get('cabinets/{id}/config/allowances',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@listTenantAllowance');
            $api->post('cabinets/{id}/config/allowances',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@storeTenantAllowance');
            $api->put('cabinets/{id}/config/allowances/{allowance_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateTenantAllowance');
            $api->delete('cabinets/{id}/config/allowances/{allowance_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@deleteTenantAllowance');
            $api->get('cabinets/{id}/config/care-acts/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\CustomCareActController@index');
            $api->get('cabinets/{id}/costum/care-acts/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@listCareTraitments');
            $api->post('cabinets/{id}/config/care-acts',
                'App\\Api\\Central\\V2\\Controllers\\CustomCareActController@storeCareTraitments');
            $api->delete('cabinets/{id}/config/care-acts/{id_care_acts}',
                'App\\Api\\Central\\V2\\Controllers\\CustomCareActController@delete');

            $api->get('cabinets/{id}/users/{user_id}/booking',
                'App\\Api\\Central\\V2\\Controllers\\BookingController@getTenantBooking');
            $api->post('cabinets/{id}/booking',
                'App\\Api\\Central\\V2\\Controllers\\BookingController@storeTenantBooking');
            $api->put('cabinets/{id}/booking/{booking_id}',
                'App\\Api\\Central\\V2\\Controllers\\BookingController@updateTenantBooking');
            $api->delete('cabinets/{id}/booking/{booking_id}',
                'App\\Api\\Central\\V2\\Controllers\\BookingController@deleteTenantBooking');
            $api->get('cabinets/{id}/config/booking/slots/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\BookingController@getSlots');
            $api->post('cabinets/{id}/config/booking/slots/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\BookingController@storeSlots');
            $api->get('cabinets/{id}/config/allowances',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@listTenantAllowance');
            $api->post('cabinets/{id}/config/allowances',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@storeTenantAllowance');
            $api->put('cabinets/{id}/config/allowances/{allowance_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateTenantAllowance');
            $api->delete('cabinets/{id}/config/allowances/{allowance_id}',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@deleteTenantAllowance');
            $api->get('cabinets/{id}/config/{user_id}/sms-time',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getSmsTimeConfig');
            $api->put('cabinets/{id}/config/{user_id}/sms-time',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateSmsTimeConfig');
            $api->get('cabinets/{id}/config/{user_id}/sms-languages',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getSmsLanguages');
            $api->put('cabinets/{id}/config/{user_id}/sms-languages',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@updateSmsLanguages');
            $api->get('cabinets/{id}/config/{user_id}/followupdata',
                'App\\Api\\Central\\V2\\Controllers\\FollowUpDataController@index');
            $api->post('cabinets/{id}/config/{user_id}/followupdata',
                'App\\Api\\Central\\V2\\Controllers\\FollowUpDataController@store');
            $api->put('cabinets/{id}/config/{data_id}/followupdata',
                'App\\Api\\Central\\V2\\Controllers\\FollowUpDataController@update');
            $api->delete('cabinets/{id}/config/{data_id}/followupdata',
                'App\\Api\\Central\\V2\\Controllers\\FollowUpDataController@delete');

            $api->get('cabinets/{id}/stats/subs',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@getSubscriptionStats');
            $api->get('cabinets/{id}/profile-visits',
                'App\\Api\\Central\\V2\\Controllers\\CabinetController@profileVisits');
            $api->get('cabinets/{id}/phone-calls', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@phoneCalls');
            //list of salesmen
            $api->get('salesmen', 'App\\Api\\Central\\V2\\Controllers\\CabinetController@salesmen');

            //Doctors
            $api->get('doctors', 'App\\Api\\Central\\V2\\Controllers\\DoctorController@index');
            $api->get('doctors/export-excel', 'App\\Api\\Central\\V2\\Controllers\\DoctorController@exportExcel');
            $api->get('doctors/stats', 'App\\Api\\Central\\V2\\Controllers\\DoctorController@getStats');
            $api->delete('doctors/{id}', 'App\\Api\\Central\\V2\\Controllers\\DoctorController@destroy');
            $api->get('doctors/{id}', 'App\\Api\\Central\\V2\\Controllers\\DoctorController@showDoctors');
            $api->put('doctors/{id}', 'App\\Api\\Central\\V2\\Controllers\\DoctorController@update');
            $api->put('doctors/{id}/is_website_visible',
                'App\\Api\\Central\\V2\\Controllers\\DoctorController@isWebsiteVisible');

            //Specialities
            $api->get('specialities', 'App\\Api\\Central\\V2\\Controllers\\UserController@listSpecialities');


            //Country
            $api->get('country', 'App\\Api\\Central\\V2\\Controllers\\CountryController@index');
            $api->post('country', 'App\\Api\\Central\\V2\\Controllers\\CountryController@store');
            $api->patch('country/{id}', 'App\\Api\\Central\\V2\\Controllers\\CountryController@update');
            $api->put('country/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\CountryController@activate');
            $api->delete('country/{id}', 'App\\Api\\Central\\V2\\Controllers\\CountryController@destroy');
            $api->get('country/{id}', 'App\\Api\\Central\\V2\\Controllers\\CountryController@show');
            $api->get('country/{id}/cities', 'App\\Api\\Central\\V2\\Controllers\\CountryController@listCities');


            //City
            $api->get('city', 'App\\Api\\Central\\V2\\Controllers\\CityController@index');
            $api->post('city', 'App\\Api\\Central\\V2\\Controllers\\CityController@store');
            $api->get('city/{id}', 'App\\Api\\Central\\V2\\Controllers\\CityController@show');
            $api->patch('city/{id}', 'App\\Api\\Central\\V2\\Controllers\\CityController@update');
            $api->delete('city/{id}', 'App\\Api\\Central\\V2\\Controllers\\CityController@destroy');


            //Medicines
            $api->get('medicines', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@index');
            $api->post('medicines', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@store');
            $api->get('medicines/export-excel', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@exportExcel');
            $api->patch('medicines/{id}', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@update');
            $api->post('medicines/import', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@import');
            $api->get('medicines/export', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@export');
            $api->delete('medicines/{id}', 'App\\Api\\Central\\V2\\Controllers\\MedicineController@destroy');

            //Exams
            $api->get('exams', 'App\\Api\\Central\\V2\\Controllers\\ExamController@index');
            $api->post('exams/import', 'App\\Api\\Central\\V2\\Controllers\\ExamController@import');
            $api->post('exams', 'App\\Api\\Central\\V2\\Controllers\\ExamController@store');
            $api->patch('exams/{id}', 'App\\Api\\Central\\V2\\Controllers\\ExamController@update');
            $api->delete('exams/{id}', 'App\\Api\\Central\\V2\\Controllers\\ExamController@destroy');

            //Care and acts
            $api->get('care-acts', 'App\\Api\\Central\\V2\\Controllers\\CareActController@index');
            $api->get('care-acts/export-excel', 'App\\Api\\Central\\V2\\Controllers\\CareActController@exportExcel');
            $api->post('care-acts', 'App\\Api\\Central\\V2\\Controllers\\CareActController@store');
            $api->patch('care-acts/{id}', 'App\\Api\\Central\\V2\\Controllers\\CareActController@update');
            $api->delete('care-acts/{id}', 'App\\Api\\Central\\V2\\Controllers\\CareActController@destroy');

            //Parapharmacy
            $api->get('parapharmacies', 'App\\Api\\Central\\V2\\Controllers\\ParapharmacyController@index');
            $api->get('parapharmacies/export-excel', 'App\\Api\\Central\\V2\\Controllers\\ParapharmacyController@exportExcel');
            $api->post('parapharmacies', 'App\\Api\\Central\\V2\\Controllers\\ParapharmacyController@store');
            $api->patch('parapharmacies/{id}', 'App\\Api\\Central\\V2\\Controllers\\ParapharmacyController@update');
            $api->delete('parapharmacies/{id}', 'App\\Api\\Central\\V2\\Controllers\\ParapharmacyController@destroy');

            // Citation
            $api->get('citations', 'App\\Api\\Central\\V2\\Controllers\\CitationController@index');
            $api->post('citations', 'App\\Api\\Central\\V2\\Controllers\\CitationController@store');
            $api->put('citations/{id}', 'App\\Api\\Central\\V2\\Controllers\\CitationController@update');
            $api->patch('citations/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\CitationController@activate');
            $api->delete('citations/{id}', 'App\\Api\\Central\\V2\\Controllers\\CitationController@destroy');

            // DashboardImage
            $api->get('wallpapers', 'App\\Api\\Central\\V2\\Controllers\\DashboardImageController@index');
            $api->post('wallpapers', 'App\\Api\\Central\\V2\\Controllers\\DashboardImageController@store');
            $api->patch('wallpapers/{id}/activate',
                'App\\Api\\Central\\V2\\Controllers\\DashboardImageController@activate');
            $api->delete('wallpapers/{id}', 'App\\Api\\Central\\V2\\Controllers\\DashboardImageController@destroy');

            // CGU
            $api->get('cgus', 'App\\Api\\Central\\V2\\Controllers\\CguController@index');
            $api->post('cgus', 'App\\Api\\Central\\V2\\Controllers\\CguController@store');
            $api->put('cgus/{id}', 'App\\Api\\Central\\V2\\Controllers\\CguController@update');
            $api->patch('cgus/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\CguController@activate');
            $api->delete('cgus/{id}', 'App\\Api\\Central\\V2\\Controllers\\CguController@destroy');

            // Transactions history
            $api->get('transactions/history/export',
                'App\\Api\\Central\\V2\\Controllers\\TransactionController@export');
            $api->get('transactions/history', 'App\\Api\\Central\\V2\\Controllers\\TransactionController@history');

            //Specialities
            $api->get('specialities/list', 'App\\Api\\Central\\V2\\Controllers\\SpecialitiesController@index');
            $api->get('specialities/export-excel', 'App\\Api\\Central\\V2\\Controllers\\SpecialitiesController@exportExcel');
            $api->post('specialities', 'App\\Api\\Central\\V2\\Controllers\\SpecialitiesController@store');
            $api->put('specialities/{id}', 'App\\Api\\Central\\V2\\Controllers\\SpecialitiesController@update');
            $api->delete('specialities/{id}', 'App\\Api\\Central\\V2\\Controllers\\SpecialitiesController@destroy');
            $api->delete('specialities/{id}/image',
                'App\\Api\\Central\\V2\\Controllers\\SpecialitiesController@deleteImage');

            //Spoken language
            $api->get('languages', 'App\\Api\\Central\\V2\\Controllers\\SpokenLanguageController@listLanguages');

            //Super specialities
            $api->get('super-specialities', 'App\\Api\\Central\\V2\\Controllers\\SuperSpecialityController@index');
            $api->get('cabinets/{id}/super-specialities/{user_id}',
                'App\\Api\\Central\\V2\\Controllers\\SuperSpecialityController@listSuperSpeciality');
            $api->post('super-specialities', 'App\\Api\\Central\\V2\\Controllers\\SuperSpecialityController@store');
            $api->patch('super-specialities/{id}',
                'App\\Api\\Central\\V2\\Controllers\\SuperSpecialityController@update');
            $api->delete('super-specialities/{id}',
                'App\\Api\\Central\\V2\\Controllers\\SuperSpecialityController@destroy');

            //Form
            $api->get('forms/', 'App\\Api\\Central\\V2\\Controllers\\FormController@list');
            $api->get('forms/with_children', 'App\\Api\\Central\\V2\\Controllers\\FormController@listWithChildren');
            $api->post('forms', 'App\\Api\\Central\\V2\\Controllers\\FormController@store');
            $api->get('forms/{id}', 'App\\Api\\Central\\V2\\Controllers\\FormController@get');
            $api->post('forms/{id}/clone', 'App\\Api\\Central\\V2\\Controllers\\FormController@cloneForm');
            $api->put('forms/{id}', 'App\\Api\\Central\\V2\\Controllers\\FormController@update');
            $api->delete('forms/{id}', 'App\\Api\\Central\\V2\\Controllers\\FormController@destroy');
            $api->post('forms/{id}/assign', 'App\\Api\\Central\\V2\\Controllers\\FormController@assign');
            $api->post('forms/{id}/duplicate', 'App\\Api\\Central\\V2\\Controllers\\FormController@duplicate');

            $api->get('forms/documents/download',
                'App\\Api\\Central\\V2\\Controllers\\FormController@downloadDocument');
            $api->post('forms/documents/upload', 'App\\Api\\Central\\V2\\Controllers\\FormController@uploadDocument');
            $api->delete('forms/documents/delete', 'App\\Api\\Central\\V2\\Controllers\\FormController@deleteDocument');


            //offers
            $api->get('offers', 'App\\Api\\Central\\V2\\Controllers\\OfferController@index');
            $api->get('offers/all', 'App\\Api\\Central\\V2\\Controllers\\OfferController@getAll');
            $api->post('offers', 'App\\Api\\Central\\V2\\Controllers\\OfferController@store');
            $api->patch('offers/{id}', 'App\\Api\\Central\\V2\\Controllers\\OfferController@update');
            $api->put('offers/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\OfferController@activate');
            $api->delete('offers/{id}', 'App\\Api\\Central\\V2\\Controllers\\OfferController@delete');

            //pack_objects
            $api->get('pack_objects', 'App\\Api\\Central\\V2\\Controllers\\PackObjectController@index');


            //packs
            $api->get('packs', 'App\\Api\\Central\\V2\\Controllers\\PackController@index');
            $api->get('packs/all', 'App\\Api\\Central\\V2\\Controllers\\PackController@getAll');
            $api->post('packs', 'App\\Api\\Central\\V2\\Controllers\\PackController@store');
            $api->patch('packs/{id}', 'App\\Api\\Central\\V2\\Controllers\\PackController@update');
            $api->put('packs/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\PackController@activate');
            $api->delete('packs/{id}', 'App\\Api\\Central\\V2\\Controllers\\PackController@delete');

            //subscriptions
            $api->get('subscriptions', 'App\\Api\\Central\\V2\\Controllers\\SubscriptionController@index');
            $api->post('subscriptions', 'App\\Api\\Central\\V2\\Controllers\\SubscriptionController@store');
            $api->patch('subscriptions/{id}', 'App\\Api\\Central\\V2\\Controllers\\SubscriptionController@update');
            $api->put('subscriptions/{id}/activate',
                'App\\Api\\Central\\V2\\Controllers\\SubscriptionController@activate');
            $api->delete('subscriptions/{id}', 'App\\Api\\Central\\V2\\Controllers\\SubscriptionController@delete');

            //subscription_packs
            $api->get('subscription_packs', 'App\\Api\\Central\\V2\\Controllers\\PackController@index');
            $api->post('subscription_packs', 'App\\Api\\Central\\V2\\Controllers\\PackController@store');
            $api->patch('subscription_packs/{id}', 'App\\Api\\Central\\V2\\Controllers\\PackController@update');
            $api->put('subscription_packs/{id}/activate',
                'App\\Api\\Central\\V2\\Controllers\\PackController@activate');
            $api->delete('subscription_packs/{id}', 'App\\Api\\Central\\V2\\Controllers\\PackController@delete');

            //Invoices
            $api->get('invoices', 'App\Api\Central\V2\Controllers\InvoiceController@globalIndex');
            $api->get('invoices/dashboard', 'App\Api\Central\V2\Controllers\InvoiceController@dashboard');
            $api->get('invoices/unpaid/export', 'App\Api\Central\V2\Controllers\InvoiceController@exportUnpaid');

            $api->get('cabinets/{id}/invoices', 'App\Api\Central\V2\Controllers\InvoiceController@index');
            $api->get('cabinets/{cabinet_id}/invoices/{id}',
                'App\Api\Central\V2\Controllers\InvoiceController@invoiceById');
            $api->post('cabinets/{cabinet_id}/invoices/{id}',
                'App\Api\Central\V2\Controllers\InvoiceController@update');

            //Payments
            $api->post('invoices/{invoice_id}/payments', 'App\Api\Central\V2\Controllers\PaymentController@store');
            $api->post('payments/{id}', 'App\Api\Central\V2\Controllers\PaymentController@update');
            $api->put('payments/{id}', 'App\Api\Central\V2\Controllers\PaymentController@update');
            $api->delete('payments/{id}', 'App\Api\Central\V2\Controllers\PaymentController@destroy');

            //list of filters (coupons, packs, subscriptions) by cabinet on the payment history section
            $api->get('invoices/offers/{cabinet_id}',
                'App\\Api\\Central\\V2\\Controllers\\InvoiceController@listOffers');
            $api->get('invoices/packs/{cabinet_id}', 'App\\Api\\Central\\V2\\Controllers\\InvoiceController@listPacks');
            $api->get('invoices/coupons/{cabinet_id}',
                'App\\Api\\Central\\V2\\Controllers\\InvoiceController@listCoupons');

            $api->get('cabinets/{cabinet_id}/invoices/{id}/documents',
                'App\\Api\\Central\\V2\\Controllers\\InvoiceDocumentsController@all');
            $api->delete('cabinets/{cabinet_id}/invoices/{invoice}/documents/{id}',
                'App\\Api\\Central\\V2\\Controllers\\InvoiceDocumentsController@destroy');
            $api->get('cabinets/{cabinet_id}/invoices/{invoice}/documents/{id}/download_url',
                'App\\Api\\Central\\V2\\Controllers\\InvoiceDocumentsController@downloadUrl');
            $api->post('cabinets/{cabinet_id}/invoices/{invoice}/documents',
                'App\\Api\\Central\\V2\\Controllers\\InvoiceDocumentsController@store');

            //Coupon
            $api->get('coupons', 'App\\Api\\Central\\V2\\Controllers\\CouponController@list');
            $api->post('coupons', 'App\\Api\\Central\\V2\\Controllers\\CouponController@store');
            $api->get('coupons/{id}', 'App\\Api\\Central\\V2\\Controllers\\CouponController@get');
            $api->put('coupons/{id}', 'App\\Api\\Central\\V2\\Controllers\\CouponController@update');
            $api->patch('coupons/{id}/activate', 'App\\Api\\Central\\V2\\Controllers\\CouponController@activate');
            $api->delete('coupons/{id}', 'App\\Api\\Central\\V2\\Controllers\\CouponController@destroy');

            //Organisations
            $api->get('organisations', 'App\\Api\\Central\\V2\\Controllers\\OrganisationController@list');
            $api->post('organisations', 'App\\Api\\Central\\V2\\Controllers\\OrganisationController@store');
            $api->post('organisations/import', 'App\\Api\\Central\\V2\\Controllers\\OrganisationController@import');
            $api->put('organisations/{id}', 'App\\Api\\Central\\V2\\Controllers\\OrganisationController@update');

            //votes
            $api->get('votes', 'App\\Api\\Central\\V2\\Controllers\\VoteController@index');
            $api->delete('votes/{id}', 'App\\Api\\Central\\V2\\Controllers\\VoteController@destroy');
            $api->get('votes/doctors', 'App\\Api\\Central\\V2\\Controllers\\VoteController@listDoctors');
            $api->get('votes/patient', 'App\\Api\\Central\\V2\\Controllers\\VoteController@listPatients');

            //blog
            $api->get('blog', 'App\\Api\\Central\\V2\\Controllers\\BlogController@index');
            $api->post('blog', 'App\\Api\\Central\\V2\\Controllers\\BlogController@store');
            $api->get('blog/{id}', 'App\\Api\\Central\\V2\\Controllers\\BlogController@show');
            $api->post('blog/{id}', 'App\\Api\\Central\\V2\\Controllers\\BlogController@update');
            $api->delete('blog/{id}', 'App\\Api\\Central\\V2\\Controllers\\BlogController@destroy');

            // Support Requests
            $api->get('support-requests', 'App\\Api\\Central\\V2\\Controllers\\SupportRequestController@index');
            $api->get('support-requests/export',
                'App\\Api\\Central\\V2\\Controllers\\SupportRequestController@export');
            $api->get('support-requests/stats',
                'App\\Api\\Central\\V2\\Controllers\\SupportRequestController@getStats');
            $api->get('support-requests/{id}', 'App\\Api\\Central\\V2\\Controllers\\SupportRequestController@show');
            $api->post('support-requests', 'App\\Api\\Central\\V2\\Controllers\\SupportRequestController@store');
            $api->patch('support-requests/{id}', 'App\\Api\\Central\\V2\\Controllers\\SupportRequestController@patch');

            // Support Responses
            $api->get('support-responses/{id}', 'App\\Api\\Central\\V2\\Controllers\\SupportResponseController@show');
            $api->post('support-responses', 'App\\Api\\Central\\V2\\Controllers\\SupportResponseController@store');
            $api->put('support-responses/{id}', 'App\\Api\\Central\\V2\\Controllers\\SupportResponseController@update');
            $api->delete('support-responses/{id}',
                'App\\Api\\Central\\V2\\Controllers\\SupportResponseController@destroy');

            // Bookings
            $api->get('bookings', 'App\\Api\\Central\\V2\\Controllers\\BookingController@index');
            $api->get('bookings/export', 'App\\Api\\Central\\V2\\Controllers\\BookingController@export');
            $api->get('bookings-stats', 'App\\Api\\Central\\V2\\Controllers\\BookingController@getStats');
            $api->get('bookings/{id}', 'App\\Api\\Central\\V2\\Controllers\\BookingController@show');
            $api->post('bookings/{id}', 'App\\Api\\Central\\V2\\Controllers\\BookingController@blacklistPatient');

            //faq
            $api->get('faq', 'App\\Api\\Central\\V2\\Controllers\\FaqController@index');
            $api->get('faq-categories', 'App\\Api\\Central\\V2\\Controllers\\FaqController@getFaqCategories');
            $api->get('faq-types', 'App\\Api\\Central\\V2\\Controllers\\FaqController@getFaqTypes');
            $api->post('faq/active/{id}', 'App\\Api\\Central\\V2\\Controllers\\FaqController@changeStatusFaq');

            $api->post('faq', 'App\\Api\\Central\\V2\\Controllers\\FaqController@store');
            $api->get('faq/{id}', 'App\\Api\\Central\\V2\\Controllers\\FaqController@show');
            $api->post('faq/{id}', 'App\\Api\\Central\\V2\\Controllers\\FaqController@update');
            $api->delete('faq/{id}', 'App\\Api\\Central\\V2\\Controllers\\FaqController@destroy');
            $api->delete('faq/question-response/{id}',
                'App\\Api\\Central\\V2\\Controllers\\FaqController@destroyQuestionResponse');

            //onboarding
            $api->get('onboarding', 'App\\Api\\Central\\V2\\Controllers\\OnboardingController@index');
            $api->post('onboarding', 'App\\Api\\Central\\V2\\Controllers\\OnboardingController@store');
            $api->get('onboarding/{id}', 'App\\Api\\Central\\V2\\Controllers\\OnboardingController@show');
            $api->post('onboarding/{id}', 'App\\Api\\Central\\V2\\Controllers\\OnboardingController@update');
            $api->post('onboarding/active/{id}',
                'App\\Api\\Central\\V2\\Controllers\\OnboardingController@changeStatusOnboarding');
            $api->delete('onboarding/{id}', 'App\\Api\\Central\\V2\\Controllers\\OnboardingController@destroy');
            $api->delete('onboarding-screen/{id}',
                'App\\Api\\Central\\V2\\Controllers\\OnboardingController@destroyScreen');

            //feedback
            $api->get('feedback', 'App\\Api\\Central\\V2\\Controllers\\FeedBackController@index');

            //feedback_types
            $api->get('feedback-types', 'App\\Api\\Central\\V2\\Controllers\\FeedBackTypesController@index');
            $api->get('feedback-types/list', 'App\\Api\\Central\\V2\\Controllers\\FeedBackTypesController@listTypes');
            $api->post('feedback-types', 'App\\Api\\Central\\V2\\Controllers\\FeedBackTypesController@store');
            $api->delete('feedback-types/{id}', 'App\\Api\\Central\\V2\\Controllers\\FeedBackTypesController@destroy');

            // Recommended Doctors
            $api->get('recommended-doctors',
                'App\\Api\\Central\\V2\\Controllers\\DoctorRecommendationController@index');
            $api->get('recommended-doctors/export-excel',
                 'App\\Api\\Central\\V2\\Controllers\\DoctorRecommendationController@exportExcel');
            $api->get('recommended-doctors/{id}',
                'App\\Api\\Central\\V2\\Controllers\\DoctorRecommendationController@show');
            $api->put('recommended-doctors/{id}',
                'App\\Api\\Central\\V2\\Controllers\\DoctorRecommendationController@update');
            $api->delete('recommended-doctors/{id}',
                'App\\Api\\Central\\V2\\Controllers\\DoctorRecommendationController@destroy');

            // Announcements
            $api->get('announcements', 'App\\Api\\Central\\V2\\Controllers\\AnnouncementController@index');
            $api->get('announcements/{id}', 'App\\Api\\Central\\V2\\Controllers\\AnnouncementController@show');
            $api->post('announcements', 'App\\Api\\Central\\V2\\Controllers\\AnnouncementController@store');
            $api->put('announcements/{id}', 'App\\Api\\Central\\V2\\Controllers\\AnnouncementController@update');
            $api->delete('announcements/{id}', 'App\\Api\\Central\\V2\\Controllers\\AnnouncementController@destroy');

            //useful Resource
            $api->post('useful_resources/upsert', 'App\\Api\\Central\\V2\\Controllers\\UsefulResourceController@upsert');
            $api->get('useful_resources', 'App\\Api\\Central\\V2\\Controllers\\UsefulResourceController@index');
            $api->delete('useful_resources/{id}', 'App\\Api\\Central\\V2\\Controllers\\UsefulResourceController@destroy');

            // Notifications
            $api->get('notifications', 'App\\Api\\Central\\V2\\Controllers\\NotificationController@index');
            $api->get('notifications/{id}', 'App\\Api\\Central\\V2\\Controllers\\NotificationController@show');
            $api->post('notifications', 'App\\Api\\Central\\V2\\Controllers\\NotificationController@store');
            $api->put('notifications/{id}', 'App\\Api\\Central\\V2\\Controllers\\NotificationController@update');
            $api->delete('notifications/{id}', 'App\\Api\\Central\\V2\\Controllers\\NotificationController@destroy');

            // Central Patient Pack
            $api->group(['prefix' => 'patients'], function (Router $api) {
                $api->get('pack-objects',
                    'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@getPackObjects');

                $api->group(['prefix' => 'packs'], function (Router $api) {
                    $api->get('/', 'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@index');
                    $api->get('{id}', 'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@show');
                    $api->post('/', 'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@store');
                    $api->put('{id}', 'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@update');
                    $api->patch('{id}/activate',
                        'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@activate');
                    $api->delete('{id}',
                        'App\\Api\\Central\\V2\\Controllers\\CentralPatientPackController@delete');
                });
            });

            // MedicalDocumentCategory
            $api->get('medical-document-categories',
                'App\\Api\\Central\\V2\\Controllers\\MedicalDocumentCategoriesController@index');
            $api->get('medical-document-categories/{id}',
                'App\\Api\\Central\\V2\\Controllers\\MedicalDocumentCategoriesController@show');
            $api->put('medical-document-categories/{id}',
                'App\\Api\\Central\\V2\\Controllers\\MedicalDocumentCategoriesController@update');

            // DO NOT UNCOMMENT THIS (IMPORTANT RULE)
            // $api->post('medical-document-categories',
            //     'App\\Api\\Central\\V2\\Controllers\\MedicalDocumentCategoriesController@store');
            // $api->delete('medical-document-categories/{id}',
            //     'App\\Api\\Central\\V2\\Controllers\\MedicalDocumentCategoriesController@destroy');

        });
});
