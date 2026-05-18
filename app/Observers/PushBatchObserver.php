<?php

namespace App\Observers;

use App\Jobs\CreateNotificationJob;
use App\Models\Central\CentralPatient;
use App\Models\Central\PushBatch;

class PushBatchObserver
{
    public function created(PushBatch $push_batch): void
    {
        $today = now()->endOfDay()->timestamp;

        if ($push_batch->scheduled_at > $today) {
            return;
        }

        $patients = CentralPatient::query()
            ->whereNotNull('fcm_token')
            ->whereNotNull('device_language');

        if ($push_batch->gender !== 'all') {
            $patients->where('gender', $push_batch->gender);
        }

        $patients = $patients->select('id', 'fcm_token', 'device_language')
            ->get();

        PushBatch::withoutEvents(function () use ($push_batch) {
            $push_batch->update(['status' => 'in_progress']);
        });

        $error_count = 0;

        if ($push_batch->language_strategy === 'force_single') {
            $lang = $push_batch->forced_language ?? 'fr';
            $grouped = collect([$lang => $patients]);
        } else {
            $grouped = $patients->groupBy('device_language');
        }

        foreach ($grouped as $lang => $grouped_patients) {
            $title = $push_batch->{'title_' . $lang} ?? null;
            $content = $push_batch->{'content_' . $lang} ?? null;

            if (!$title || !$content) {
                // $error_count += $grouped_patients->count();
                continue;
            }

            $title = 'Docdialy : ' . $title;

            $notifications_data = $grouped_patients->map(function ($patient) use (
                $push_batch,
                $title,
                $content,
                $lang
            ) {
                return [
                    'type' => 'push_notification',
                    'central_appointment_id' => null,
                    'central_patient_id' => $patient->id,
                    'tenant_id' => null,
                    'title' => $title,//'push_notification_' . $lang,
                    'content' => $content,
                    'push_notifiable_id' => $push_batch->id,
                    'push_notifiable_type' => PushBatch::class,
                    'fcm_token' => $patient->fcm_token,
                    'push_notification_title' => $title,
                    'batch_uuid' => $push_batch->id,
                    'lang' => $lang,
                ];
            });

            $notifications_data->chunk(100)->each(function ($chunk) {
                CreateNotificationJob::dispatch($chunk->values()->all());
            });
        }

        PushBatch::withoutEvents(function () use ($push_batch, $error_count) {
            $push_batch->update([
                'status' => 'completed',
                'error_count' => $error_count,
                'sent_at' => now()->timestamp,
            ]);
        });

    }

    public function updated(PushBatch $push_batch): void
    {
        $today = now()->endOfDay()->timestamp;

        if ($push_batch->scheduled_at > $today) {
            return;
        }

        $patients = CentralPatient::query()
            ->whereNotNull('fcm_token')
            ->whereNotNull('device_language');

        if ($push_batch->gender !== 'all') {
            $patients->where('gender', $push_batch->gender);
        }

        $patients = $patients->select('id', 'fcm_token', 'device_language')
            ->get();

        PushBatch::withoutEvents(function () use ($push_batch) {
            $push_batch->update(['status' => 'in_progress']);
        });
        $error_count = 0;

        if ($push_batch->language_strategy === 'force_single') {
            $lang = $push_batch->forced_language ?? 'fr';
            $grouped = collect([$lang => $patients]);
        } else {
            $grouped = $patients->groupBy('device_language');
        }

        foreach ($grouped as $lang => $grouped_patients) {
            $title = $push_batch->{'title_' . $lang} ?? null;
            $content = $push_batch->{'content_' . $lang} ?? null;

            if (!$title || !$content) {
                // $error_count += $grouped_patients->count();
                continue;
            }

            $title = 'Docdialy : ' . $title;

            $notifications_data = $grouped_patients->map(function ($patient) use (
                $push_batch,
                $title,
                $content,
                $lang
            ) {
                return [
                    'type' => 'push_notification',
                    'central_appointment_id' => null,
                    'central_patient_id' => $patient->id,
                    'tenant_id' => null,
                    'title' => $title,//'push_notification_' . $lang,
                    'content' => $content,
                    'push_notifiable_id' => $push_batch->id,
                    'push_notifiable_type' => PushBatch::class,
                    'fcm_token' => $patient->fcm_token,
                    'push_notification_title' => $title,
                    'batch_uuid' => $push_batch->id,
                    'lang' => $lang,
                ];
            });

            $notifications_data->chunk(100)->each(function ($chunk) {
                CreateNotificationJob::dispatch($chunk->values()->all());
            });
        }

        PushBatch::withoutEvents(function () use ($push_batch, $error_count) {
            $push_batch->update([
                'status' => 'completed',
                'error_count' => $error_count,
                'sent_at' => now()->timestamp,
            ]);
        });
    }

}
