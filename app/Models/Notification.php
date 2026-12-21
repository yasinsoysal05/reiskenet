<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
  use HasFactory;

  protected $table = 'notifications';

  protected $casts = [
    'data' => 'array'
  ];

  public static function getAllNotifications(User $user)
  {
    return $user->notifications()->get();
  }
}
