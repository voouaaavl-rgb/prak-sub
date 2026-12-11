<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendee extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    public function registrations() { return $this->hasMany(Registration::class); }
}
