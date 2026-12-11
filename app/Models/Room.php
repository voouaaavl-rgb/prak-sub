<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    public function channel() { return $this->belongsTo(Channel::class); }
}
