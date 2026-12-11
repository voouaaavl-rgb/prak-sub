<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User;

class Organizer extends User
{
    public $timestamps = false;
    protected $hidden = ['password_hash'];
    protected $authPasswordName = 'password_hash';
    protected $rememberTokenName = '';

    public function events() { return $this->hasMany(Event::class); }
}
