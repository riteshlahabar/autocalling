<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class Caller extends Authenticatable
{
    use Notifiable;
    use HasApiTokens;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'mobile_number',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'password' => 'hashed', // Laravel 10+ automatic hashing
    ];

    /**
     * Check if password matches (uses Hash::check automatically)
     */
    public function checkPassword($password)
    {
        return Hash::check($password, $this->password);
    }
    
    public function rawData()
{
    return $this->hasMany(RawData::class, 'caller_id');
}
}
