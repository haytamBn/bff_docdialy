<?php

namespace App\Traits;

use App\User;
use Illuminate\Support\Facades\DB;

trait HasParents
{
    /**
     * A user may have multiple parents (users).
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function parents()
    {
        return $this->belongsToMany('App\User', 'user_parent','user_id', 'parent_id');
    }

    /**
     * Assign the given parents to the user.
     *
     * @param  array $parents
     *
     * @return mixed
     */
    public function assignParents($parents)
    {
        if(is_array($parents)){
            $parentsArray=$parents;
        }else{
            $parentsArray=explode(',', $parents);
        }
        DB::table('user_parent')->where('user_id' , $this->id)->delete();
        foreach ($parentsArray as $parent) {
            if(!IsNullOrEmptyString($parent)){
                $parentUser=User::find($parent);
                if($parentUser){
                    DB::table('user_parent')->insert(['user_id' => $this->id, 'parent_id' => $parentUser->id]);
                }
            }

        }
        return true;
    }

    /**
     * Determine if the user has the given role.
     *
     * @param  mixed $parent
     *
     * @return boolean
     */
    public function hasParent($parent)
    {
        if (is_integer($parent)) {
            return $this->parents->contains($parent);
        }

        if (is_array($parent)) {
            foreach ($parent as $p) {
                if ($this->hasParent($p)) {
                    return true;
                }
            }

            return false;
        }

        return !!$parent->intersect($this->parents)->count();
    }

}
