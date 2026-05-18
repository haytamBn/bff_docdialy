<?php

use App\Api\Website\V2\Controllers\UtilityController;
use Dingo\Api\Routing\Router;

/** @var Router $api */
$api = app(Router::class);

$api->version(['v2', 'v1'], function (Router $api) {
    // CMI Payment
    $api->post('{id}/cmi/okfail', 'App\\Api\\Tenant\\V2\\Controllers\\CmiPayController@okFail');
    $api->post('cmi/callback', 'App\\Api\\Tenant\\V2\\Controllers\\CmiPayController@callback');
    $api->post('cmi/patient/okfail', 'App\\Api\\Central\\V2\\Controllers\\CmiPayController@okFail');
    $api->post('cmi/patient/callback', 'App\\Api\\Central\\V2\\Controllers\\CmiPayController@callback');
    $api->post('cmi/tele_callback', 'App\\Api\\Tenant\\V2\\Controllers\\CmiPayController@teleconsultationCallback');

    //website api

    $api->group(['prefix' => 'website/auth'], function (Router $api) {
        $api->post('login', 'App\\Api\\Website\\V2\\Controllers\\LoginController@login');
        $api->post('register', 'App\\Api\\Website\\V2\\Controllers\\SignUpController@signUp');
        $api->post('/verify-email', 'App\\Api\\Website\\V2\\Controllers\\VerifyController@VerifyEmail');
        $api->post('/verify/{token}', 'App\\Api\\Website\\V2\\Controllers\\VerifyController@VerifyToken');
        $api->post('recovery', 'App\\Api\\Website\\V2\\Controllers\\PasswordResetController@create');
        $api->post('reset', 'App\\Api\\Website\\V2\\Controllers\\PasswordResetController@reset');
        $api->post('resetpassword/verify/{token}',
            'App\\Api\\Website\\V2\\Controllers\\PasswordResetController@verifyToken');
        $api->post('logout', 'App\\Api\\Website\\V2\\Controllers\\LogoutController@logout');

    });

    $api->group(['prefix' => 'website'], function (Router $api) {
        $api->get('random_doctors', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getRandomDoctors');
        $api->get('sitemap', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@siteMap');
        $api->get('doctors', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@index');
        $api->get('countries', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getCountries');
        $api->get('specialities', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@listSpecialities');
        $api->post('demo/pro', 'App\\Api\\Website\\V2\\Controllers\\DemoRequestController@demoProRequest');
        $api->get('object-request-type',
            'App\\Api\\Website\\V2\\Controllers\\DemoRequestController@getObjectRequestType');
        $api->get('static-settings', [UtilityController::class, 'getStaticSettings']);

        $api->group(['prefix' => 'doctors/{id}'], function (Router $api) {
            $api->get('profile', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorProfile');
            $api->get('presentation', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorPresentation');
            $api->get('images', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorImages');
            $api->get('video', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorVideo');
            $api->get('care-acts', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorCareActs');
            $api->get('conventions', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorConventions');
            $api->get('certifications', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorCertifications');
            $api->get('appointments', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorAppointment');
            $api->get('languages', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorLanguages');
            $api->get('otherplaces', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorOtherplaces');
            $api->get('comments', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorComments');
            $api->get('localization', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorLocalization');
            $api->get('schema-doctor', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@schemaDoctor');

        });

        $api->get('footer/search/list', 'App\\Api\\Website\\V2\\Controllers\\PatientController@footerSearchList');
        $api->get('doctors/names', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getDoctorsNames');
        $api->post('booking-activities', 'App\\Api\\Website\\V2\\Controllers\\BookingActivityController@store');

        $api->get('blog', 'App\\Api\\Website\\V2\\Controllers\\BlogController@index');
        $api->get('blog/{slug}', 'App\\Api\\Website\\V2\\Controllers\\BlogController@show');
        $api->post('blog-visiting', 'App\\Api\\Website\\V2\\Controllers\\BlogController@blogVisiting');

        $api->get('faq/{id}', 'App\\Api\\Website\\V2\\Controllers\\FaqController@index');
        $api->get('faq-categories', 'App\\Api\\Website\\V2\\Controllers\\FaqController@getFaqCategories');

        $api->post('contact-us', 'App\\Api\\Website\\V2\\Controllers\\ContactController@store');
        
        $api->post('external-documents/{token}/validate-access', 'App\\Api\\Website\\V2\\Controllers\\ExternalDocumentController@validateAccess');
        $api->get('external-documents/{token}', 'App\\Api\\Website\\V2\\Controllers\\ExternalDocumentController@show');
        $api->post('external-documents/{token}/verify-otp', 'App\\Api\\Website\\V2\\Controllers\\ExternalDocumentController@verifyOtp');
        $api->post('external-documents/{token}/resend-otp', 'App\\Api\\Website\\V2\\Controllers\\ExternalDocumentController@resendOtp');
        $api->post('external-documents/{token}/request-access', 'App\\Api\\Website\\V2\\Controllers\\ExternalDocumentController@requestAccess');

    });


    $api->group(['prefix' => 'website', 'middleware' => ['auth:website-api', 'jwt.auth', 'check.blacklist']],
        function (Router $api) {
            $api->get('protected', function () {
                return response()->json([
                    'message' => 'Website : Access to protected resources granted! You are seeing this text as you provided the token correctly.'
                ]);
            });

            $api->get('me', 'App\\Api\\Website\\V2\\Controllers\\UserController@me');

            $api->post('votes', 'App\\Api\\Website\\V2\\Controllers\\VoteController@store');
            $api->post('appointments', 'App\\Api\\Website\\V2\\Controllers\\CentralAppointmentController@store');
            $api->put('appointments/cancel/{id}',
                'App\\Api\\Website\\V2\\Controllers\\CentralAppointmentController@cancelRDV');
            $api->get('freeslots/{id}',
                'App\\Api\\Website\\V2\\Controllers\\CentralAppointmentController@getFreeSlots');
            $api->get('doctors/{id}', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@show');
            $api->get('doctors/types/{id}', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getAppointmentTypes');
            $api->get('doctors/votes/{id}', 'App\\Api\\Website\\V2\\Controllers\\DoctorController@getVotesDoctor');
            $api->patch('patients/changepassword',
                'App\\Api\\Website\\V2\\Controllers\\PatientController@changePassword');
            $api->get('patients/appointments/history',
                'App\\Api\\Website\\V2\\Controllers\\PatientController@appointmentsHistory');
            $api->get('patients/appointments/upcoming',
                'App\\Api\\Website\\V2\\Controllers\\PatientController@upcomingAppointments');
            $api->get('patients/appointments/history/canceled',
                'App\\Api\\Website\\V2\\Controllers\\PatientController@canceledAppointmentsHistory');
            $api->patch('profile', 'App\\Api\\Website\\V2\\Controllers\\PatientController@updateProfile');
            $api->get('profile', 'App\\Api\\Website\\V2\\Controllers\\PatientController@profile');

            $api->post('profiles/avatar', 'App\\Api\\Website\\V2\\Controllers\\CentralPatientDocumentController@store');
            $api->get('profiles/avatar', 'App\\Api\\Website\\V2\\Controllers\\CentralPatientDocumentController@index');

            $api->post('suggest/doctor', 'App\\Api\\Website\\V2\\Controllers\\PatientController@suggestDoctor');

        });
});
