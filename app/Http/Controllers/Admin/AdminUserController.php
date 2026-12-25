<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserPasswordRequest;
use App\Http\Requests\User\UpdateUserRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Mail;

use App\Mail\UserCreatedSendInfo;

use Auth;
use App\Models\User;



class AdminUserController extends Controller
{
    protected $redirectTo = "/admin/users";

    public function index(Request $request)
    {
        $this->authorize('view', User::class);

        if(auth()->user()->role == 'owner') {
            $users = User::when($request->input('search'), function ($query, $userName) {
                                $query->where('user_name', 'LIKE', '%'.$userName.'%');
                            })->paginate(12);
        } else {
            $users = User::where('role','<>','owner')
            ->when($request->input('search'), function ($query, $userName) {
                $query->where('user_name', 'LIKE', '%'.$userName.'%');
            })
            ->paginate(12);
        }
        
        return view('admin.users.list')->with('users', $users);
    }

    public function create()
    {
        $this->authorize('create', User::class);
        $roles = User::roles();

        return view('admin.users.create')
            ->with('roles', $roles);
    }

    public function store(StoreUserRequest $request)
    {
        $this->authorize('create', User::class);

        $user = new User;
        $user->user_name = $request->input('user_name');
        $user->email = $request->input('email');
        $user->password = Hash::make($request->input('password'));
        $user->role = $request->input('role');

        $user->save();

        try {
            Mail::to($user->email)->queue(new UserCreatedSendInfo($user, $request->input('password')));
        } catch (\Throwable $e) {
            report($e);

            return redirect($this->redirectTo)->with('success', __('admin.UserCreated').' Bilgilendirme e-postası gönderilemedi; giriş bilgilerini kendiniz iletin.');
        }

        return redirect($this->redirectTo)->with('success', __('admin.UserCreated'));
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);
        $roles = User::roles();
        
        return view('admin.users.edit')->with('user', $user)->with('roles', $roles);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $this->authorize('update', $user);

        $user->user_name = $request->input('user_name');
        $user->email = $request->input('email');
        // Rolü yalnızca kullanıcı yönetebilenler değiştirir; kimse kendi rolünü, hiç kimse site sahibinin rolünü değiştiremez.
        if ($request->input('role') && auth()->user()->can('changeRole', $user)) {
            $user->role = $request->input('role');
        }

        $user->save();

        return redirect()->back()->with('success', __('admin.UserUpdated'));
    }

    public function updatePassword(UpdateUserPasswordRequest $request, User $user)
    {
        $this->authorize('updatePwd', $user);

        if (!(Hash::check($request->get('current-password'), auth()->user()->password))) {
            // The passwords matches
            return redirect()->back()->with("error", __('admin.CurrentPasswordWrong'));
        }
        else {
            $user->password = Hash::make($request->input('password'));

            $user->save();

            return redirect()->back()->with('success', __('admin.PasswordUpdated'));
        }
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);
        $user->delete();
        
        return redirect($this->redirectTo)->with('success', __('admin.UserDeleted'));
    }

    public function profile() 
    {
        $me = auth()->user();

        return view('admin.users.profile')->with('me', $me);
    }
}
