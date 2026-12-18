<?php namespace App;

use Illuminate\Database\Eloquent\Model;

class Modem extends Model {

    protected $primaryKey = 'ip_hash';

    public $incrementing = false;

    protected $guarded = [];

	public function node() {
	    return $this->hasOne('App\Node', 'mark_hash');
    }

    public function imei() {
        return $this->hasOne('App\ImeiCode', 'ip_hash');
    }
}
