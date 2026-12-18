<?php namespace App;

use Illuminate\Database\Eloquent\Model;

class Node extends Model {

    protected $primaryKey = 'mark_hash';

    public $incrementing = false;

    protected $guarded = [];

	public function users()
    {
        return $this->belongsToMany('App\User', 'node_user', 'mark_hash', 'user_id');
    }
    
    public function daily_readings()
    {
        return $this->hasMany('App\DayReading', 'mark_hash');
    }
    
    public function hourly_readings()
    {
        return $this->hasMany('App\HourReading', 'mark_hash');
    }
    
    public function device()
    {
        return $this->belongsTo('App\Device');
    }
    
    public function employee()
    {
        return $this->belongsTo('App\Employee');
    }

    public function modem()
    {
        return $this->hasOne('App\Modem', 'mark_hash');
    }
}
