<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Setting;

class User extends Authenticatable
{
  use HasFactory, Notifiable;

  /**
   * The attributes that are mass assignable.
   *
   * @var array
   */
  protected $fillable = [
    'user_name',
    'email',
    'password',
    'role'
  ];

  /**
   * The attributes that should be hidden for arrays.
   *
   * @var array
   */
  protected $hidden = [
    'password',
    'remember_token',
  ];

  /**
   * The attributes that should be cast to native types.
   *
   * @var array
   */
  protected $casts = [
    'email_verified_at' => 'datetime',
  ];

  public function isOwner()
  {
    return $this->role === 'owner';
  }

  public function isAdmin()
  {
    return $this->role === 'admin';
  }

  public function isManager()
  {
    return $this->role === 'manager';
  }

  public static function roles()
  {
    return ['editor', 'manager', 'admin'];
  }

  protected static function getAllAdminUsers()
  {
    return User::where('role', '=', 'admin')->get();
  }

  public static function GetNotificationRules()
  {
    $recipients = User::query()
      ->whereIn('role', ['owner', 'admin'])
      ->get();

    $settings = Setting::where('option_name', 'site_email')->first();
    if ($settings && filled($settings->option_value)) {
      $siteMailUser = new User;
      $siteMailUser->fill(['email' => $settings->option_value]);
      $recipients = $recipients->push($siteMailUser);
    }

    return $recipients->unique('email')->values();
  }
    public static function getInfoMail()
  {
    $data = User::where('role', '=', 'admin')->get();

    // site_email ayarından email ekle
    $settings = Setting::where('option_name', 'site_email')->first();
    if ($settings && $settings->option_value != '' && $settings->option_value != null) {
      $userCol = collect(new User());
      $user = new User();
      $user->fill(['email' => $settings->option_value]);
      $userCol->push($user);
      $data = $data->merge($userCol);
    }

    return $data;
  }
}
