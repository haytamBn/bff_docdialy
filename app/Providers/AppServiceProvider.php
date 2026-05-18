<?php

namespace App\Providers;

use App\Allergie;
use App\Appointment;
use App\AppointmentType;
use App\Bill;
use App\BillPayment;
use App\Booking;
use App\Certification;
use App\ConfigCustomCareAct;
use App\Consultation;
use App\Convention;
use App\Ddr;
use App\Models\Central\Blog;
use App\Models\Central\BookingActivity;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralAppointment;
use App\Models\Central\Cgu;
use App\Models\Central\PushBatch;
use App\Models\Central\SpokenLanguage;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Models\Central\SuperSpeciality;
use App\Models\Central\SupportResponse;
use App\Notification;
use App\Observers\BlogObserver;
use App\Observers\BookingActivityObserver;
use App\Observers\CareActObserver;
use App\Observers\CentralAppointmentObserver;
use App\Observers\ConfigAndBookingObserver;
use App\Observers\MeCacheFlushObserver;
use App\Observers\PatientsIndexCacheFlushObserver;
use App\Observers\PatientsShowCacheFlushObserver;
use App\Observers\ProfileAvatarObserver;
use App\Observers\ProfileCertificationObserver;
use App\Observers\ProfileConventionObserver;
use App\Observers\ProfileDocumentObserver;
use App\Observers\ProfileLanguageObserver;
use App\Observers\ProfileObserver;
use App\Observers\ProfileOtherPlaceObserver;
use App\Observers\ProfileSuperSpecialityObserver;
use App\Observers\PushBatchObserver;
use App\Observers\RoleObserver;
use App\Observers\PaymentObserver;
use App\Observers\TenantAppointmentNotificationSMSObserver;
use App\Observers\TenantAppointmentObserver;
use App\Observers\TenantAppointmentTypeObserver;
use App\Observers\UserSpecialitiesObserver;
use App\OnlineAppointment;
use App\OtherPlace;
use App\Patient;
use App\PatientContact;
use App\PatientDocument;
use App\Pregnancy;
use App\Profile;
use App\ProfileCertification;
use App\ProfileConvention;
use App\ProfileDocument;
use App\ProfileLanguage;
use App\ProfileOtherPlace;
use App\ProfileSuperSpeciality;
use App\RiskFactor;
use App\User;
use App\UserSpecialities;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\TenantManager;
use Tenancy;
use Validator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        tenancy()->hook('bootstrapped', function (TenantManager $tenantManager) {
            PermissionRegistrar::$cacheKey = 'spatie.permission.cache.tenant.' . $tenantManager->getTenant('id');
        });

        Tenancy::hook('bootstrapped', function ($tenancy) {
            Booking::observe(ConfigAndBookingObserver::class);
            ProfileDocument::observe(ProfileDocumentObserver::class);
        });

        Validator::extend('without_spaces', function ($attr, $value) {
            return preg_match('/^\S*$/u', $value);
        });

        $me_models = [
            Cabinet::class,
            Cgu::class,
            SupportResponse::class,
            OnlineAppointment::class,
            User::class,
            UserSpecialities::class,
            Subscription::class,
            SubscriptionPack::class,
            Permission::class,
            Notification::class
        ];

        $patients_index_models = [
            Patient::class,
            Appointment::class,
        ];

        $patients_show_models = [
            Patient::class,
            PatientDocument::class,
            Pregnancy::class,
            Ddr::class,
            PatientContact::class,
            Consultation::class,
            Bill::class,
            BillPayment::class,
            Appointment::class,
            Allergie::class,
            RiskFactor::class,
        ];

        foreach ($me_models as $me_model) {
            $me_model::observe(MeCacheFlushObserver::class);
        }

        foreach ($patients_index_models as $patients_index_model) {
            $patients_index_model::observe(PatientsIndexCacheFlushObserver::class);
        }

        foreach ($patients_show_models as $patients_show_model) {
            $patients_show_model::observe(PatientsShowCacheFlushObserver::class);
        }

        ProfileCertification::observe(ProfileCertificationObserver::class);
        Certification::observe(ProfileCertificationObserver::class);

        ProfileConvention::observe(ProfileConventionObserver::class);
        Convention::observe(ProfileConventionObserver::class);

        ProfileLanguage::observe(ProfileLanguageObserver::class);
        SpokenLanguage::observe(ProfileLanguageObserver::class);

        ProfileOtherPlace::observe(ProfileOtherPlaceObserver::class);
        OtherPlace::observe(ProfileOtherPlaceObserver::class);

        ProfileSuperSpeciality::observe(ProfileSuperSpecialityObserver::class);
        SuperSpeciality::observe(ProfileSuperSpecialityObserver::class);

        Booking::observe(ConfigAndBookingObserver::class);
        ConfigCustomCareAct::observe(CareActObserver::class);
        ProfileDocument::observe(ProfileDocumentObserver::class);
        Profile::observe(ProfileObserver::class);
        User::observe(ProfileAvatarObserver::class);

        Appointment::observe(TenantAppointmentObserver::class);
        Blog::observe(BlogObserver::class);
        Appointment::observe(TenantAppointmentNotificationSMSObserver::class);
        AppointmentType::observe(TenantAppointmentTypeObserver::class);
        UserSpecialities::observe(UserSpecialitiesObserver::class);
        BookingActivity::observe(BookingActivityObserver::class);
        CentralAppointment::observe(CentralAppointmentObserver::class);
        PushBatch::observe(PushBatchObserver::class);
        \App\Models\Central\Payment::observe(PaymentObserver::class);

        Role::observe(RoleObserver::class);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
