<?php

namespace App\Http\Controllers\Admin;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminNotificationsController extends Controller
{

  protected $redirectTo = "/admin/notifications";

  /**
   * Create a new controller instance.
   *
   * @return void
   */
  public function __construct()
  {
    $this->middleware('auth');
  }

  public function index()
  {
    // $this->authorize('view', Notifications::class);

    $me = User::find(auth()->user()->id);
    $notifications = $me->notifications()->get();

    return view('admin.notifications.list')->with('notifications', $notifications);
  }

  protected function handle($id)
  {
    $notification = Notification::find($id);

    $notification_data = json_decode(json_encode($notification->data), true);

    if (!$notification->read_at) {
      $notification->read_at = now();
      $notification->save();
    }

    return redirect($notification_data['url']);
  }

  protected function markAllAsRead()
  {

    auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    return back();
  }
}
