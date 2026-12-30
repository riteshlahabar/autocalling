<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Call extends Model {
  protected $fillable=['user_id','number','received','duration_seconds','occurred_at'];
  protected $casts=['received'=>'boolean','occurred_at'=>'datetime'];
  public function user(){ return $this->belongsTo(User::class); }
  public function results(){ return $this->hasMany(CallResult::class); }
}
