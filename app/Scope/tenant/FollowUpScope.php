<?php

namespace App\Scope\tenant;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class FollowUpScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereHas('followUpData', function ($query) {
            $query->where('active', '=', true);
        });
    }
}