<?php

use App\Api\Tenant\V2\Controllers\NotificationController;
use App\Api\Tenant\V2\Controllers\SharedDocumentController;
use Dingo\Api\Routing\Router;

/** @var Router $api */
$api = app(Router::class);

$api->version(['v1', 'v2'], function (Router $api) {
    $api->group(['prefix' => 'tenant/auth'], function (Router $api) {
        $api->post('signup', 'App\\Api\\Tenant\\V2\\Controllers\\SignUpController@signUp');
        $api->post('login', 'App\\Api\\Tenant\\V2\\Controllers\\LoginController@login');
        $api->post('recovery', 'App\\Api\\Tenant\\V2\\Controllers\\PasswordResetController@create');
        $api->post('reset', 'App\\Api\\Tenant\\V2\\Controllers\\PasswordResetController@reset');
        $api->post('logout', 'App\\Api\\Tenant\\V2\\Controllers\\LogoutController@logout');
        $api->post('refresh', 'App\\Api\\Tenant\\V2\\Controllers\\RefreshController@refresh');
    });


    // Teleconsultation
    $api->get('tenant/teleconsultation_patient/{id}',
        'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@SetupTeleconsultationClient');
    $api->get('tenant/teleconsultation_patient/v2/{session_name}',
        'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@SetupTeleconsultationZoomClient');
    $api->get('tenant/teleconsultation_patient/generate/v2/{session_name}',
        'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@generateTokenZoomPatient');
    $api->put('tenant/consumptions/teleconsultation',
        'App\\Api\\Tenant\\V2\\Controllers\\OffersController@updateConsumptionTeleconsultation');
    $api->get('tenant/lang', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@getAppsLang');
    $api->get('tenant/cmi/payTeleconsultation/{roomId}',
        'App\\Api\\Tenant\\V2\\Controllers\\CmiPayController@teleconsultationPay');
    $api->get('myprisme/appointments',
        'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getOpenGlobalAppointments');
    $api->post('myprisme/appointments',
        'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@myPrsimeWebSiteStore');
    $api->group(['prefix' => 'tenant', 'middleware' => ['jwt.auth', 'jwt.verify', 'checkactivation']],
        function (Router $api) {


            $api->group(['middleware' => 'checkOfferSubscription'], function (Router $api) {

                //Appointments
                $api->get('doctors', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@getDoctors');
                $api->post('appointments', 'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@store');
                $api->delete('appointments/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@destroy');
                $api->get('appointments/{id}/show', 'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@show');
                $api->get('appointments/{id}/exists',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@checkPatientAppointements');
                $api->get('appointments/nextmeeting/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getNextMeeting');
                $api->put('appointments/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@update');
                $api->patch('appointments/validate/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@validateBookedOnlineAppointment');
                $api->patch('appointments/canceled/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@canceledBookedOnlineAppointment');
                $api->get('appointments',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getGlobalAppointments');
                $api->get('bookonline',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getGlobalBookOnlineAppointments');
                $api->get('appointments/today',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getCurrentAppointments');
                $api->get('appointments/count',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getCurrentCountStatusAppointments');
                $api->get('appointments/month/count',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getCountAppointmentsByMonth');
                $api->get('appointments/day',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getAppointmentsPerDay');
                $api->get('appointments/free_slots',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@getAppointmentsFreeSlots');
                $api->get('appointments/teleconsultation/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@SetupTeleconsultationDoctor');
                $api->get('appointments/teleconsultation/v2/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@SetupTeleconsultationZoomDoctor');
                $api->get('appointments/teleconsultation/generate/v2/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentController@generateTokenZoomDoctor');

                $api->group(['prefix' => 'doctors/count'], function (Router $api) {
                    $api->get('onlineappointments',
                        'App\\Api\\Tenant\\V2\\Controllers\\StatisticsController@countOnlineAppointments');
                    $api->get('coments', 'App\\Api\\Tenant\\V2\\Controllers\\StatisticsController@countComments');
                    $api->get('sms', 'App\\Api\\Tenant\\V2\\Controllers\\StatisticsController@countSms');
                    $api->get('profile-visits',
                        'App\\Api\\Tenant\\V2\\Controllers\\StatisticsController@profileVisits');
                    $api->get('phone-calls', 'App\\Api\\Tenant\\V2\\Controllers\\StatisticsController@phoneCalls');
                });

                //Users
                $api->post('users',
                    'App\\Api\\Tenant\\V2\\Controllers\\UserController@store')->middleware('checkConsumptionUsers');
                $api->put('users/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@update');
                $api->patch('users/changepassword/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\UserController@changePassword');
                $api->put('users/activate/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@activateUser');
                $api->get('me', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@me');
                $api->get('users', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@index');
                $api->get('users/show/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@show');
                $api->patch('users/assign/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@assignRoleToUser');
                $api->post('users/{user_id}/avatars', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@storeAvatar');
                $api->delete('users/{user_id}/avatars',
                    'App\\Api\\Tenant\\V2\\Controllers\\UserController@destroyAvatar');


                // Profile
                $api->post('profile', 'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@store');
                $api->get('profile', 'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@index');
                $api->get('profile_ar', 'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@getArabicProfile');
                $api->put('profile_ar', 'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@updateArabicProfile');
                $api->put('profile/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@update');

                $api->get('profile/certifications/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@listProfileCertifications');
                $api->post('profile/certifications/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@addAndAssignCertification');
                $api->delete('profile/certifications/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@deselectCertification');

                $api->get('profile/otherplaces/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@listProfileOtherPlaces');
                $api->post('profile/otherplaces/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@addAndAssignOtherPlace');
                $api->delete('profile/otherplaces/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@deselectOtherPlace');

                $api->get('profile/conventions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@listProfileConventions');
                $api->post('profile/conventions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@addAndAssignConvention');
                $api->delete('profile/conventions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@deselectConvention');

                $api->get('profile/languages/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@listProfileLanguages');
                $api->post('profile/languages/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@addAndAssignLanguage');
                $api->delete('profile/languages/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@deselectLanguage');

                $api->get('profile/superspecialities/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@listProfileSuperSpecialities');
                $api->post('profile/superspecialities/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@addAndAssignSuperSpeciality');
                $api->delete('profile/superspecialities/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@deselectSuperSpeciality');

                $api->put('profile/otherplaces/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@updateOtherPlace');
                $api->put('profile/certifications/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileController@updateCertification');

                //Roles
                $api->post('roles', 'App\\Api\\Tenant\\V2\\Controllers\\RoleController@store');
                $api->get('roles', 'App\\Api\\Tenant\\V2\\Controllers\\RoleController@index');
                $api->delete('roles/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\RoleController@destroy');
                $api->patch('roles/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\RoleController@update');

                //Permission
                $api->get('permissions', 'App\\Api\\Tenant\\V2\\Controllers\\PermissionController@index');
                $api->get('permissions/{module}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PermissionController@getPermissionsModule');


                //Patient
                $api->get('patients', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@index');
                $api->get('patients/export', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@exportExcel');
                $api->get('patients/archived', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@archived');
                $api->get('patients/nextvisit/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@getNextVisit');
                $api->get('patients/contact/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@getContact');
                $api->get('patients/filter', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@filter');
                $api->get('patients/search', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@search');
                $api->get('patients/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@show');
                $api->post('patients',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@store')->middleware('checkConsumptionPatients');
                $api->post('patients/control/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@createControl');
                $api->put('patients/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@update');
                $api->get('patients/{id}/bills', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@patientBills');
                $api->get('patients/{id}/export-consultation-summary',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@exportConsultationSummary');
                $api->put('patients/archive/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@archive');
                $api->put('patients/unarchive/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@unarchive');
                $api->delete('patients/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@destroy');

                //Document
                $api->get('patients/{patient_id}/documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@index');
                $api->get('patients/{patient_id}/documents/{id}/download_url',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@downloadUrl');
                $api->post('patients/{patient_id}/documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@store');
                $api->put('patients/{patient_id}/documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@update');
                $api->patch('patients/{patient_id}/documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@updateNameOfDocument');
                $api->delete('patients/{patient_id}/documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@destroy');

                //Document
                $api->get('profiles/{user_id}/documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileDocumentController@index');
                $api->get('profiles/{user_id}/documents/{id}/download_url',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileDocumentController@downloadUrl');
                $api->post('profiles/{user_id}/documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileDocumentController@store');
                $api->put('profiles/{user_id}/documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileDocumentController@update');
                $api->delete('profiles/{user_id}/documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ProfileDocumentController@destroy');

                // Patients Notes
                $api->get('patients/{patient_id}/notes', 'App\\Api\\Tenant\\V2\\Controllers\\NotesController@index');
                $api->post('patients/{patient_id}/note', 'App\\Api\\Tenant\\V2\\Controllers\\NotesController@store');
                $api->put('patients/{patient_id}/note/{note_id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\NotesController@update');
                $api->delete('patients/{patient_id}/note/{note_id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\NotesController@destroy');

                // Patients Doctor Referrals
                $api->get('patients/{patient_id}/doctor-referrals',
                    'App\\Api\\Tenant\\V2\\Controllers\\DoctorReferralController@index');
                $api->get('doctor-referrals',
                    'App\\Api\\Tenant\\V2\\Controllers\\DoctorReferralController@listDoctorReferrals');
                $api->post('patients/{patient_id}/doctor-referrals',
                    'App\\Api\\Tenant\\V2\\Controllers\\DoctorReferralController@store');
                $api->put('doctor-referrals/{doctor_referral_id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\DoctorReferralController@update');
                $api->delete('patients/{patient_id}/doctor-referrals/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\DoctorReferralController@destroy');

                //AppointmentType
                $api->get('config/appointments/types/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentTypeController@index');
                $api->get('config/appointments', 'App\\Api\\Tenant\\V2\\Controllers\\AppointmentTypeController@list');
                $api->post('config/appointments/types',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentTypeController@store');
                $api->put('config/appointments/types/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentTypeController@update');
                $api->delete('config/appointments/types/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\AppointmentTypeController@destroy');

                //PrescriptionTemplate

                $api->get('config/templates',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionTemplateController@index');
                $api->get('config/templates/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionTemplateController@show');
                $api->post('config/templates',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionTemplateController@store');
                $api->put('config/templates/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionTemplateController@update');
                $api->delete('config/templates/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionTemplateController@destroy');

                $api->get('forms/documents/download',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionTemplateController@downloadDocument');


                //TimeSlot
                $api->get('config/appointments/timeslot/{id?}',
                    'App\\Api\\Tenant\\V2\\Controllers\\TimeslotController@index');
                $api->post('config/appointments/timeslot',
                    'App\\Api\\Tenant\\V2\\Controllers\\TimeslotController@store');
                $api->put('config/appointments/timeslot/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\TimeslotController@update');
                $api->delete('config/appointments/timeslot/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\TimeslotController@destroy');


                //Nomenclatures
                $api->get('config/bills/nomenclatures',
                    'App\\Api\\Tenant\\V2\\Controllers\\NomenclatureController@index');
                $api->get('config/bills/algorithm',
                    'App\\Api\\Tenant\\V2\\Controllers\\NomenclatureController@getAlgorithm');
                $api->post('config/bills/nomenclatures',
                    'App\\Api\\Tenant\\V2\\Controllers\\NomenclatureController@store');
                $api->delete('config/bills/nomenclatures',
                    'App\\Api\\Tenant\\V2\\Controllers\\NomenclatureController@destroy');

                //booking
                $api->get('config/booking/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\BookingController@index');
                $api->get('config/sms_history',
                    'App\\Api\\Tenant\\V2\\Controllers\\BookingController@getSentSMSHistory');
                $api->get('config/booking/slots/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBookingController@getSlots');
                $api->post('config/booking', 'App\\Api\\Tenant\\V2\\Controllers\\BookingController@store');
                $api->post('config/booking/slots/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBookingController@storeSlots');
                $api->put('config/booking/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\BookingController@update');
                $api->delete('config/booking/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\BookingController@destroy');

                // Doctor's appointment type
                $api->get('config/doctors/{id}/appointment-types',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBookingController@getDoctorAppointmentTypes');

                //Config template header/footer
                $api->get('config/template', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigTemplateController@show');
                $api->post('config/template', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigTemplateController@store');
                //$api->put('config/template/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigTemplateController@update');
                $api->post('config/template/upload-media',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigTemplateController@upload');

                //Allowance
                $api->post('allowances', 'App\\Api\\Tenant\\V2\\Controllers\\AllowanceController@store');
                $api->get('allowances', 'App\\Api\\Tenant\\V2\\Controllers\\AllowanceController@list');
                $api->put('allowances/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\AllowanceController@update');
                $api->put('allowances/{id}/activate',
                    'App\\Api\\Tenant\\V2\\Controllers\\AllowanceController@activate');
                $api->delete('allowances/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\AllowanceController@delete');


                //FollowUpData
                $api->post('followupdata', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpDataController@store');
                $api->get('followupdata', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpDataController@list');
                $api->put('followupdata/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpDataController@update');
                $api->put('followupdata/{id}/activate',
                    'App\\Api\\Tenant\\V2\\Controllers\\FollowUpDataController@activate');
                $api->delete('followupdata/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpDataController@delete');

                //FollowUp
                $api->post('followup', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpController@store');
                $api->get('followup/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpController@index');
                $api->put('followup/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpController@update');
                $api->delete('followup/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\FollowUpController@delete');

                $api->get('consumptions/teleconsultation',
                    'App\\Api\\Tenant\\V2\\Controllers\\OffersController@getConsumptionTeleconsultation');

                //Consultations
                $api->get('consultations/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@index');
                $api->get('consultations/existing/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@getExistingPendingConsultation');
                $api->get('consultations/{id}/prescription',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@getPrescription');
                $api->get('consultations/{id}/prescription_documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@getAllByConsultationId');
                $api->get('consultations/step/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@getCurrentStep');
                $api->get('consultations/show/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@show');
                $api->patch('consultations/step/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@setCurrentStep');
                $api->post('consultations', 'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@store');
                $api->post('consultations/withoutappointment',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@storeWithoutAppointment');
                $api->put('consultations/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@update');

                //Open prescriptions
                $api->get('open-prescriptions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\OpenPrescriptionController@index');
                $api->get('open-prescriptions/show/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\OpenPrescriptionController@show');
                $api->post('open-prescriptions', 'App\\Api\\Tenant\\V2\\Controllers\\OpenPrescriptionController@store');
                $api->put('open-prescriptions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\OpenPrescriptionController@update');
                $api->delete('open-prescriptions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\OpenPrescriptionController@destroy');

                //Consultations with no Bills
                $api->get('consultations/noBills/{patientId}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationController@getConsultationsWithNoBills');

                //ConsultationDocument
                $api->get('consultations/{consultation_id}/documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationDocumentController@index');
                $api->post('consultations/{consultation_id}/documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationDocumentController@store');
                $api->post('consultations/{consultation_id}/share-documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@shareDocuments');
                $api->post('prescriptions/{patient_id}/share-documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@shareDocumentPrescription');
                $api->get('consultations/{consultation_id}/documents/{id}/download_url',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationDocumentController@downloadUrl');
                $api->delete('consultations/{consultation_id}/documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationDocumentController@destroy');

                $api->post('patients/{patient_id}/share-documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientDocumentController@shareDocuments');

                //Prescriptions
                // $api->get('prescriptions', 'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionController@index');
                $api->get('consultations/{consultation_id}/prescriptions',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionController@show');
                $api->get('consultations/{consultation_id}/consultation_prescriptions',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationPrescriptionController@index');
                $api->get('consultations/consultation_prescriptions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationPrescriptionController@show');
                $api->put('consultations/consultation_prescriptions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationPrescriptionController@update');
                $api->delete('consultations/consultation_prescriptions/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationPrescriptionController@destroy');
                $api->post('consultations/{consultation_id}/prescriptions',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionController@store');
                $api->post('consultations/{consultation_id}/consultation_prescriptions',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConsultationPrescriptionController@store');
                $api->put('consultations/{consultation_id}/prescriptions',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionController@update');
                $api->delete('consultations/{consultation_id}/prescriptions',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionController@destroy');

                //PrescriptionDocuments
                $api->get('consultations/{consultation_id}/prescription_documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@show');
                $api->post('consultations/{consultation_id}/prescription_documents',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@store');
                $api->post('consultations/{consultation_id}/prescription_documents/batch',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@batchStore');
                $api->patch('consultations/{consultation_id}/prescription_documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@update');
                $api->put('consultations/{consultation_id}/prescription_documents/batch',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@batchUpdate');
                $api->delete('consultations/{consultation_id}/prescription_documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PrescriptionDocumentController@destroy');

                //Bills
                $api->get('bills', 'App\\Api\\Tenant\\V2\\Controllers\\BillController@index');
                $api->get('bills/export', 'App\\Api\\Tenant\\V2\\Controllers\\BillController@exportExcel');
                $api->get('bills/calculate_or_create/{consultation_id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\BillController@calculateOrCreate');
                $api->post('bills', 'App\\Api\\Tenant\\V2\\Controllers\\BillController@store');
                $api->put('bills/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\BillController@update');
                $api->put('bills/payments/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\BillController@updatePayment');
                $api->delete('bills/payments/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\BillController@deletePayment');

                //Dashboard
                $api->get('dashboard/bills', 'App\\Api\\Tenant\\V2\\Controllers\\DashboardController@bills');
                $api->get('dashboard/patients', 'App\\Api\\Tenant\\V2\\Controllers\\DashboardController@patients');
                $api->get('dashboard/allowances', 'App\\Api\\Tenant\\V2\\Controllers\\DashboardController@allowances');
                $api->get('dashboard/productivity',
                    'App\\Api\\Tenant\\V2\\Controllers\\DashboardController@productivity');

                //Cabinet
                $api->patch('cabinet', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@updateCabinet');
                $api->patch('cabinet/cgu_date',
                    'App\\Api\\Tenant\\V2\\Controllers\\UserController@updateCabinetCguDate');

                //Referential
                $api->get('organisations', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getOrganisations');
                $api->get('medecines', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getMedicines');
                $api->get('exams', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getExams');
                $api->get('anapaths', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getAnapaths');
                $api->get('endoscopies', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getEndoscopies');
                $api->get('biologies', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getBiologies');
                $api->get('parapharmacies',
                    'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getParapharmacies');
                $api->get('care-acts', 'App\\Api\\Tenant\\V2\\Controllers\\ReferentialController@getCareActs');


                //Custom Exams
                $api->get('custom/exams', 'App\\Api\\Tenant\\V2\\Controllers\\CustomExamController@index');
                $api->post('custom/exams', 'App\\Api\\Tenant\\V2\\Controllers\\CustomExamController@store');
                $api->patch('custom/exams/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\CustomExamController@update');

                //Custom Care and acts
                $api->get('custom/care-acts', 'App\\Api\\Tenant\\V2\\Controllers\\CustomCareActController@index');
                $api->post('custom/care-acts', 'App\\Api\\Tenant\\V2\\Controllers\\CustomCareActController@store');
                $api->patch('custom/care-acts/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomCareActController@update');

                // Config Care Act
                $api->get('config/care-acts/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigCareActController@index');
                $api->post('config/care-acts', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigCareActController@store');
                $api->delete('config/care-acts/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigCareActController@delete');

                // Config Bulk SMS
                $api->get('config/sms-languages',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@getSmsLanguages');
                $api->get('config/sms-time',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@getSmsTimeConfig');
                $api->get('config/statistics', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@statistics');
                $api->get('config/patients', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@patientsList');
                $api->post('config/bulksms', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@sendBulkSMS');
                $api->put('config/sms-languages',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@updateSmsLanguages');
                $api->put('config/sms-time',
                    'App\\Api\\Tenant\\V2\\Controllers\\ConfigBulkSMSController@updateSmsTimeConfig');

                // Config Votes
                $api->get('config/votes', 'App\\Api\\Tenant\\V2\\Controllers\\ConfigVoteController@index');

                //Other Exams
                $api->get('other/exams', 'App\\Api\\Tenant\\V2\\Controllers\\OtherExamController@index');
                $api->post('other/exams', 'App\\Api\\Tenant\\V2\\Controllers\\OtherExamController@store');
                $api->patch('other/exams/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\OtherExamController@update');


                //Custom Medecines
                $api->get('custom/medicines', 'App\\Api\\Tenant\\V2\\Controllers\\CustomMedicineController@index');
                $api->post('custom/medicines', 'App\\Api\\Tenant\\V2\\Controllers\\CustomMedicineController@store');
                $api->patch('custom/medicines/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomMedicineController@update');
                $api->post('dosage', 'App\\Api\\Tenant\\V2\\Controllers\\CustomMedicineController@storeDosage');
                $api->delete('custom/medicines/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomMedicineController@destroy');

                //Custom Endoscopies
                $api->get('custom/endoscopies', 'App\\Api\\Tenant\\V2\\Controllers\\CustomEndoscopyController@index');
                $api->post('custom/endoscopies', 'App\\Api\\Tenant\\V2\\Controllers\\CustomEndoscopyController@store');
                $api->patch('custom/endoscopies/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomEndoscopyController@update');

                //Custom Parapharmacies
                $api->get('custom/parapharmacies',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomParapharmacyController@index');
                $api->post('custom/parapharmacies',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomParapharmacyController@store');
                $api->patch('custom/parapharmacies/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomParapharmacyController@update');
                $api->delete('custom/parapharmacies/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomParapharmacyController@destroy');

                //Custom Anapaths
                $api->get('custom/anapaths', 'App\\Api\\Tenant\\V2\\Controllers\\CustomAnapathController@index');
                $api->post('custom/anapaths', 'App\\Api\\Tenant\\V2\\Controllers\\CustomAnapathController@store');
                $api->patch('custom/anapaths/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomAnapathController@update');

                //Custom Biologies
                $api->get('custom/biologies', 'App\\Api\\Tenant\\V2\\Controllers\\CustomBiologyController@index');
                $api->post('custom/biologies', 'App\\Api\\Tenant\\V2\\Controllers\\CustomBiologyController@store');
                $api->patch('custom/biologies/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\CustomBiologyController@update');


                //Stats
                $api->get('stats/appointements',
                    'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getDocAppointements');
                $api->get('stats/expired-appointements',
                    'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getDocExpiredAppointements');
                $api->get('stats/subs/', 'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getSubscriptionStats');
                $api->get('stats/evalpatients/{filter?}',
                    'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getEvalPatients');
                $api->get('stats/report/{filter?}', 'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getReport');
                $api->get('stats/bills', 'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getBills');
                $api->get('stats/subscription-details',
                    'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getSubDeatils');
                $api->get('stats/{filter?}', 'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getStats');
                $api->get('citations', 'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getCitations');
                $api->get('wallpapers', 'App\\Api\\Tenant\\V2\\Controllers\\StatsController@getDashboardImages');

                //Countries and cities for select items

                $api->get('country/list', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@listCountries');
                $api->get('country/{id}/cities', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@listCities');

                $api->get('risk_factors/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@listRiskFactors');
                $api->post('risk_factors/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@addAndAssignRiskFactor');
                $api->delete('risk_factors/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@deselectRiskFactor');

                $api->get('allergies/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@listAllergies');
                $api->post('allergies/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@addAndAssignAllergie');
                $api->delete('allergies/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@deselectAllergie');

                $api->get('antecedents/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@listAntecedents');
                $api->put('antecedents/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\PatientController@updateAntecedents');
                $api->post('antecedents/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@addAndAssignAntecedent');
                $api->delete('antecedents/patient/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientController@deselectAntecedent');

                //Specialities
                $api->get('specialities', 'App\\Api\\Tenant\\V2\\Controllers\\UserController@listSpecialities');

                // CHAT ROOMS
                $api->get('chat-users', 'App\\Api\\Tenant\\V2\\Controllers\\ChatRoomController@listUsers');
                $api->get('chat-rooms', 'App\\Api\\Tenant\\V2\\Controllers\\ChatRoomController@listRooms');
                $api->get('chat-rooms/{user_id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\ChatRoomController@findOrCreateChatRoom');

                // pregnancy
                $api->get('patients/{patientId}/pregnancies',
                    'App\\Api\\Tenant\\V2\\Controllers\\PregnancyController@show');
                $api->post('patients/{patientId}/pregnancies',
                    'App\\Api\\Tenant\\V2\\Controllers\\PregnancyController@store');
                $api->put('patients/{patientId}/pregnancies/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PregnancyController@update');
                $api->put('patients/{patientId}/pregnancies/{id}/archive',
                    'App\\Api\\Tenant\\V2\\Controllers\\PregnancyController@archive');
                $api->get('patients/{patientId}/pregnancies/archive',
                    'App\\Api\\Tenant\\V2\\Controllers\\PregnancyController@index');

                // Support Requests
                $api->get('support-requests', 'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@index');
                $api->get('support-requests/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@show');
                $api->post('support-requests', 'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@store');
                $api->put('support-requests/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@update');
                $api->delete('support-requests/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@destroy');
                $api->delete('support-request-documents/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@deleteSupportRequestDocument');

                $api->group(['prefix' => 'beta'], function (Router $api) {
                    $api->get('me', 'App\\Api\\Tenant\\BETA\\Controllers\\UserController@meCached');

                    //Permission
                    $api->get('permissions', 'App\\Api\\Tenant\\BETA\\Controllers\\PermissionController@index');
                    $api->get('permissions/modules',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PermissionController@getPermissionsModules');

                    // Patient
                    $api->get('patients', 'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@index');

                    $api->get('patients/{id}', 'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@show');
                    $api->get('patients/{patient_id}/documents',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientDocumentController@index');

                    $api->get('allergies/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@listAllergies');
                    $api->post('allergies/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@addAndAssignAllergy');
                    $api->delete('allergies/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@deselectAllergy');

                    $api->get('antecedents/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@listAntecedents');
                    $api->put('antecedents/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@updateAntecedents');
                    $api->post('antecedents/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@addAndAssignAntecedent');
                    $api->delete('antecedents/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@deselectAntecedent');

                    $api->get('risk_factors/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@listRiskFactors');
                    $api->post('risk_factors/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@addAndAssignRiskFactor');
                    $api->delete('risk_factors/patient/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@deselectRiskFactor');


                    $api->get('patients/{patient_id}/notes',
                        'App\\Api\\Tenant\\BETA\\Controllers\\NotesController@index');
                    $api->post('patients/{patient_id}/note',
                        'App\\Api\\Tenant\\BETA\\Controllers\\NotesController@store');
                    $api->put('patients/{patient_id}/note/{note_id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\NotesController@update');
                    $api->delete('patients/{patient_id}/note/{note_id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\NotesController@destroy');


                    $api->get('patients/nextvisit/{id}',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@getNextVisit');
                    $api->get('patients/{id}/export-consultation-summary',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@exportConsultationSummary');

                    $api->get('patients/{id}/bills',
                        'App\\Api\\Tenant\\BETA\\Controllers\\PatientController@patientBills');

                    $api->get('patients/{id}/consultations',
                        'App\\Api\\Tenant\\BETA\\Controllers\\ConsultationController@index');
                    $api->get('patients/{id}/consultations/list',
                        'App\\Api\\Tenant\\BETA\\Controllers\\ConsultationController@consultationList');
                    $api->get('consultations/{id}/details',
                        'App\\Api\\Tenant\\BETA\\Controllers\\ConsultationController@consultationDetails');

                    $api->get('patients/{id}/open-prescriptions',
                        'App\\Api\\Tenant\\BETA\\Controllers\\OpenPrescriptionController@index');

                });

                $api->get('shared-documents',
                    [SharedDocumentController::class, 'index']);
                $api->post('shared-documents/{batch_uuid}',
                    [SharedDocumentController::class, 'store']);

                // Notifications
                $api->get('notifications', [NotificationController::class, 'index']);
                $api->get('notifications/summary', [NotificationController::class, 'summary']);
                $api->put('notifications/mark-as-read',
                    [NotificationController::class, 'markAsRead']);
                $api->put('notifications/mark-as-visited',
                    [NotificationController::class, 'markAsVisited']);
                $api->delete('notifications/{batch_uuid}',
                    [NotificationController::class, 'destroy']);

                // ddrs
                $api->group(['prefix' => 'patients/{patientId}/ddrs'], function (Router $api) {
                    $api->get('/', 'App\\Api\\Tenant\\V2\\Controllers\\DdrController@index');
                    $api->post('/', 'App\\Api\\Tenant\\V2\\Controllers\\DdrController@store');
                    $api->get('/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\DdrController@show');
                    $api->put('/{id}', 'App\\Api\\Tenant\\V2\\Controllers\\DdrController@update');
                });

                // Support Responses
                $api->put('support-responses/{id}/mark-as-viewed',
                    'App\\Api\\Tenant\\V2\\Controllers\\SupportRequestController@markAsViewed');

                $api->group(['prefix' => 'config/vaccinations'], function (Router $api) {
                    $api->get('/', 'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@index');
                    $api->get('{id}', 'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@show');
                    $api->post('/', 'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@store');
                    $api->put('/', 'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@updateByFamilyName');
                    $api->put('{id}', 'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@update');
                    $api->patch('{id}/status',
                        'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@changeStatus');
                    $api->patch('/status',
                        'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@changeStatusByFamilyName');
                    $api->delete('/',
                        'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@destroyByFamilyName');
                    $api->delete('{id}',
                        'App\\Api\\Tenant\\V2\\Controllers\\VaccinationController@destroy');
                });

                $api->get('patients/{patient_id}/vaccinations',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientVaccinationController@index');
                $api->post('patients/{patient_id}/vaccinations',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientVaccinationController@storeOrUpdate');
                $api->get('patients/{patient_id}/vaccinations/{id}',
                    'App\\Api\\Tenant\\V2\\Controllers\\PatientVaccinationController@show');

            });


            //Offers and Packs
            $api->get('offers', 'App\\Api\\Tenant\\V2\\Controllers\\OffersController@offers');
            $api->get('offers/subscriptions',
                'App\\Api\\Tenant\\V2\\Controllers\\OffersController@currentSubscriptions');
            $api->get('offers/subscriptionpacks',
                'App\\Api\\Tenant\\V2\\Controllers\\OffersController@currentSubscriptionsPacks');
            $api->get('offers/consumptions',
                'App\\Api\\Tenant\\V2\\Controllers\\OffersController@consumptionOfferPacks');
            $api->get('offers/invoices', 'App\\Api\\Tenant\\V2\\Controllers\\OffersController@invoices');
            $api->get('packs', 'App\\Api\\Tenant\\V2\\Controllers\\OffersController@packs');
            $api->post('coupon/validate', 'App\\Api\\Tenant\\V2\\Controllers\\OffersController@validateCoupon');
            $api->post('invoices/calculate',
                'App\\Api\\Tenant\\V2\\Controllers\\OffersController@calculateInvoiceTotal');
            $api->post('invoices/pay', 'App\\Api\\Tenant\\V2\\Controllers\\OffersController@storeInvoice');


            $api->group(['middleware' => 'jwt.verify'], function (Router $api) {
            });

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
        });


    $api->group(['prefix' => 'tenant'], function (Router $api) {


        $api->get('home', 'App\Api\Tenant\V2\Controllers\HomeController@index');
        $api->get('debug-sentry', function () {
            throw new Exception('My first Sentry error!');
        });
        $api->get('hello', function () {
            return response()->json([
                'message' => 'This is a simple example of item returned by your APIs. Everyone can see it.'
            ]);
        });
    });
});
/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider
| with the tenancy and web middleware groups. Good luck!
|
*/

Route::get('/app', function () {
    return 'This is your multi-tenant application. The id of the current tenant is ' . tenant('id');
});
