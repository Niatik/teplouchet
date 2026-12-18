<?php namespace App;

use Illuminate\Database\Eloquent\Model;

class ImeiCode extends Model {

    protected $primaryKey = 'imei';

    public $incrementing = false;

    protected $guarded = [];

    public function modem() {
        return $this->hasOne('App\Modem', 'ip_hash');
    }
}
