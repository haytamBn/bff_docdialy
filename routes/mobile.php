<?php

use App\Api\Mobile\V2\Controllers\AnnouncementController;
use App\Api\Mobile\V2\Controllers\BlogController;
use App\Api\Mobile\V2\Controllers\CentralAppointmentController;
use App\Api\Mobile\V2\Controllers\CentralPatientDocumentController;
use App\Api\Mobile\V2\Controllers\CentralPatientMobileAppVersionController;
use App\Api\Mobile\V2\Controllers\CmiPayController;
use App\Api\Mobile\V2\Controllers\DoctorController;
use App\Api\Mobile\V2\Controllers\FaqController;
use App\Api\Mobile\V2\Controllers\FavoriteCentralDoctorController;
use App\Api\Mobile\V2\Controllers\LoginController;
use App\Api\Mobile\V2\Controllers\LogoutController;
use App\Api\Mobile\V2\Controllers\NotificationController;
use App\Api\Mobile\V2\Controllers\OnboardingController;
use App\Api\Mobile\V2\Controllers\PackController;
use App\Api\Mobile\V2\Controllers\PasswordResetController;
use App\Api\Mobile\V2\Controllers\ProfilePatientController;
use App\Api\Mobile\V2\Controllers\RefreshController;
use App\Api\Mobile\V2\Controllers\SignUpController;
use App\Api\Mobile\V2\Controllers\UserController;
use App\Api\Mobile\V2\Controllers\UtilityController;
use App\Api\Mobile\V2\Controllers\VoteController;
use Dingo\Api\Routing\Router;

/** @var Router $api */
$api = app(Router::class);

$api->version(['v2', 'v1'], function (Router $api) {

    $api->group(['prefix' => 'mobile'], function (Router $api) {
        // App version
        $api->get('app-version/latest/{os_type}',
            [CentralPatientMobileAppVersionController::class, 'latestAppVersion']);
        $api->post('device-id',
            [CentralPatientMobileAppVersionController::class, 'storeDeviceId']);

        // Utilities
        $api->get('countries', [UtilityController::class, 'getCountries']);
        $api->get('specialities', [UtilityController::class, 'listSpecialities']);
        $api->get('useful_resources', [UtilityController::class, 'getUsefulResources']);
        $api->get('spoken-languages', [UtilityController::class, 'getSpokenLanguages']);

        // On Boarding
        $api->get('onboarding', [OnboardingController::class, 'index']);
        $api->get('static-settings', [UtilityController::class, 'getStaticSettings']);

        $api->group(['prefix' => 'auth'], function (Router $api) {
            // Auth
            $api->post('login', [LoginController::class, 'login']);
            $api->post('recovery', [PasswordResetController::class, 'sendResetEmail']);
            $api->post('reset', [PasswordResetController::class, 'resetPassword']);
            $api->post('check-token', [PasswordResetController::class, 'checkToken']);
            // $api->post('forgot', [\App\Api\Mobile\V2\Controllers\PasswordResetController::class, 'checkUser']); // not used for now (doesnt respect privacy)
            $api->post('register', [SignUpController::class, 'signUp']);
            $api->post('/resend-token', [SignUpController::class, 'resendToken']);
            $api->post('/verify/{token}', [SignUpController::class, 'verifyToken']);
        });

        $api->group(['middleware' => ['mobile.guard', 'check.blacklist']], function (Router $api) {
            // FCM & App version
            $api->post('app-version',
                [CentralPatientMobileAppVersionController::class, 'store']);

            // Auth
            $api->post('auth/refresh', [RefreshController::class, 'refresh']);
            $api->post('auth/logout', [LogoutController::class, 'logout']);
            $api->get('me', [UserController::class, 'me']);

            // Blogs
            $api->get('blogs', [BlogController::class, 'index']);
            $api->get('blogs/featured', [BlogController::class, 'featured']);
            $api->get('blogs/{id}', [BlogController::class, 'show']);
            $api->post('blog-activities', [BlogController::class, 'blogVisiting']);

            // Booking
            $api->post('booking-activities',
                [UtilityController::class, 'bookingVisiting']);

            // Notifications
            $api->get('notifications', [NotificationController::class, 'index']);
            $api->put('notifications/mark-as-read',
                [NotificationController::class, 'markAsRead']);
            $api->put('notifications/mark-as-visited',
                [NotificationController::class, 'markAsVisited']);
            $api->delete('notifications/{id}',
                [NotificationController::class, 'destroy']);

            // Doctors
            $api->get('doctors', [DoctorController::class, 'index']);
            $api->get('doctors/{id}', [DoctorController::class, 'show']);
            $api->get('doctors/{id}/free-slots',
                [DoctorController::class, 'getFreeSlots']);
            $api->get('doctors/{id}/appointment-types',
                [DoctorController::class, 'getAppointmentsTypes']);
            $api->get('doctors/{id}/votes', [DoctorController::class, 'getVotes']);
            $api->post('doctors/{id}/favorite',
                [FavoriteCentralDoctorController::class, 'toggleFavoriteCentralDoctor']);

            // Vote
            $api->post('votes', [VoteController::class, 'store']);

            // Appointments
            $api->get('appointments', [CentralAppointmentController::class, 'index']);
            $api->post('appointments', [CentralAppointmentController::class, 'store']);
            $api->put('appointments/{id}/cancel',
                [CentralAppointmentController::class, 'cancelRDV']);

            // download document
            $api->get('documents/download',
                [UtilityController::class, 'downloadDocument']);

            // Profile
            $api->get('profile',
                [ProfilePatientController::class, 'getCentralPatientInfos']);
            $api->get('profile/avatar', [ProfilePatientController::class, 'getAvatar']);
            $api->post('profile/avatar',
                [ProfilePatientController::class, 'updateAvatar']);
            $api->get('profile/votes',
                [VoteController::class, 'getCentralPatientVotes']);
            $api->get('profile/votes/{id}',
                [VoteController::class, 'getCentralPatientVote']);
            $api->get('profile/favorite-doctors',
                [FavoriteCentralDoctorController::class, 'listFavoriteCentralDoctors']);
            $api->put('profile/device-languages',
                [ProfilePatientController::class, 'updateCentralPatientDeviceLanguage']);
            $api->put('profile',
                [ProfilePatientController::class, 'updateCentralPatientInfos']);
            $api->put('profile/credentials',
                [ProfilePatientController::class, 'updateCentralPatientCredentials']);
            $api->post('otp/verify/{token}',
                [UtilityController::class, 'verifyOtpAndUpdate']);
            $api->post('otp/resend', [UtilityController::class, 'resendOtp']);
            $api->put('profile/votes/{id}',
                [VoteController::class, 'updateCentralPatientVotes']);
            $api->delete('profile/votes/{id}',
                [VoteController::class, 'deleteCentralPatientVotes']);

            $api->post('suggest/doctor',
                [ProfilePatientController::class, 'suggestDoctor']);

            $api->get('faq/{id}', [FaqController::class, 'index']);
            $api->get('faq-categories', [FaqController::class, 'getFaqCategories']);

            $api->post('feedback', [FaqController::class, 'storeFeedback']);
            $api->get('feedback-types', [FaqController::class, 'getFeedbackTypes']);

            // Announcements
            $api->get('announcements', [AnnouncementController::class, 'index']);

            // packs
            $api->get('usage/storage', [PackController::class, 'getStorageUsage']);
            $api->get('packs', [PackController::class, 'getPacks']);
            $api->post('packs/pay', [PackController::class, 'storePackPay']);

            //cmi
            $api->post('packs/pay/{id}', [PackController::class, 'payPack']);

            // documents
            $api->get('medical-document-categories',
                [CentralPatientDocumentController::class, 'getMedicalDocumentCategories']);
            $api->get('medical-document-categories/{id}/documents',
                [CentralPatientDocumentController::class, 'index']);
            $api->delete('medical-document-categories/{id}/documents',
                [CentralPatientDocumentController::class, 'documentsDeleteByCategories']);
            $api->get('medical-documents/grouped-by-categories',
                [CentralPatientDocumentController::class, 'getDocumentsByCategories']);
            $api->get('medical-documents/{id}', [CentralPatientDocumentController::class, 'show']);
            $api->post('medical-documents',
                [CentralPatientDocumentController::class, 'store']);
            $api->put('medical-documents/{id}',
                [CentralPatientDocumentController::class, 'update']);
            $api->delete('medical-documents/{id}',
                [CentralPatientDocumentController::class, 'destroy']);
            $api->delete('medical-documents',
                [CentralPatientDocumentController::class, 'bulkDestroy']);

            $api->post('share/medical-documents',
                [CentralPatientDocumentController::class, 'shareMedicalDocuments']);
        });
    });
});