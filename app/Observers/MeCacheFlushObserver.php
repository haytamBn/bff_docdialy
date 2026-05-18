<?php

namespace App\Observers;

use Illuminate\Support\Facades\Log;

class MeCacheFlushObserver
{
    public function created($model): void
    {
        $uri = optional(request()->route())->uri();
        if (str_starts_with($uri, '/api/backoffice')) {
            Log::channel('cache')->info('MeCacheFlushObserver created method called from backoffice.');
            tenantCacheFlush('me', null, null, true);
        } else {
            Log::channel('cache')->info('MeCacheFlushObserver created method called.');
            tenantCacheFlush('me');
        }
    }


    public function updated($model): void
    {
        $uri = optional(request()->route())->uri();
        if (str_starts_with($uri, '/api/backoffice')) {
            Log::channel('cache')->info('MeCacheFlushObserver updated method called from backoffice.');
            tenantCacheFlush('me', null, null, true);
        } else {
            Log::channel('cache')->info('MeCacheFlushObserver updated method called.');
            tenantCacheFlush('me');
        }
    }

    public function deleted($model): void
    {
        $uri = optional(request()->route())->uri();
        if (str_starts_with($uri, '/api/backoffice')) {
            Log::channel('cache')->info('MeCacheFlushObserver deleted method called from backoffice.');
            tenantCacheFlush('me', null, null, true);
        } else {
            Log::channel('cache')->info('MeCacheFlushObserver deleted method called.');
            tenantCacheFlush('me');
        }
    }
}
