<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public $timestamps = false;
    protected $hidden = ['password_hash'];
    /** Usa el hash bcrypt compartido con el CMS PHP para autenticar al mismo usuario. */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }
}
