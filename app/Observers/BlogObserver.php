<?php

namespace App\Observers;

use App\Jobs\CreateNotificationJob;
use App\Models\Central\Blog;
use App\Models\Central\CentralPatient;
use Carbon\Carbon;

class BlogObserver
{
    public function created(Blog $blog): void
    {
        $this->sendIfEligible($blog);
    }

    private function sendIfEligible(Blog $blog): void
    {
        $today = Carbon::now()->endOfDay()->timestamp;

        if (
            !$blog->content_mobile ||
            $blog->share_at > $today
        ) {
            return;
        }

        $lang = $blog->lang;

        $patients = CentralPatient::query()
            ->whereNotNull('fcm_token')
            ->where('device_language', $lang)
            ->select('id', 'fcm_token')
            ->get();

        if ($patients->isEmpty()) {
            return;
        }

        $title = 'Docdialy : ' . $blog->title;
        $truncated_body = truncateWords($blog->content_mobile);

        $document = $blog->documents()->first();
        $image = $document ? $document->getDownloadUrl() : null;

        $patients->chunk(100)->each(function ($chunk) use (
            $blog,
            $title,
            $truncated_body,
            $image,
            $lang
        ) {
            $notifications = [];
            foreach ($chunk as $patient) {
                $notifications[] = [
                    'type' => 'other',
                    'central_appointment_id' => null,
                    'central_patient_id' => $patient->id,
                    'tenant_id' => null,
                    'title' => 'blog',
                    'content' => $truncated_body,
                    'push_notifiable_id' => $blog->id,
                    'push_notifiable_type' => Blog::class,
                    'fcm_token' => $patient->fcm_token,
                    'push_notification_title' => $title,
                    'push_notification_image' => $image,
                    'lang' => $lang,
                ];
            }

            CreateNotificationJob::dispatch($notifications);
        });
    }

    public function updated(Blog $blog): void
    {
        if ($blog->isDirty('active') && $blog->active) {
            $this->sendIfEligible($blog);
        }
    }
}
