<?php namespace App;

use Illuminate\Database\Eloquent\Model;

class DayReading extends Model {

    protected $guarded = [];

	public function node()
    {
        return $this->belongsTo('App\Node');
    }
}
