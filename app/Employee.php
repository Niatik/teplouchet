<?php namespace App;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model {

    protected $guarded = [];

	public function nodes()
    {
        return $this->hasMany('App\Node');
    }

}
