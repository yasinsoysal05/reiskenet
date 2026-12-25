{{-- USERS --}}
@extends('layouts/layoutMaster')

@section('content')
    <div class="container">
        <div class="row justify-content-center user">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        {{ __('admin.Edit') }}
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('users.update', ['user' => $user->id]) }}">
                            @method('put')
                            @csrf

                            <div class=" row">
                                <label for="user_name"
                                    class="col-md-4 col-form-label text-md-right">{{ __('admin.UserName') }}</label>
                                <div class="col-md-6">
                                    <input id="user_name" type="text"
                                        class="form-control{{ $errors->has('user_name') ? ' is-invalid' : '' }}"
                                        name="user_name" value="{{ $user->user_name }}" required autofocus>

                                    @if ($errors->has('user_name'))
                                        <span class="invalid-feedback">
                                            <strong>{{ $errors->first('user_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class=" row">
                                <label for="email"
                                    class="col-md-4 col-form-label text-md-right">{{ __('admin.Email') }}</label>
                                <div class="col-md-6">
                                    <input id="email" type="email"
                                        class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" name="email"
                                        value="{{ $user->email }}" required>

                                    @if ($errors->has('email'))
                                        <span class="invalid-feedback">
                                            <strong>{{ $errors->first('email') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            @can('changeRole', $user)
                                <div class=" row">
                                    <label for="role"
                                        class="col-md-4 col-form-label text-md-right">{{ __('admin.Role') }}</label>
                                    <div class="col-md-6">
                                        <select id="role" name="role"
                                            class="form-control{{ $errors->has('role') ? ' is-invalid' : '' }}" required>
                                            <option value="" disabled
                                                @if ($user->role == '') {{ 'selected' }} @endif hidden>
                                                {{ __('admin.SelectValue') }}</option>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role }}"
                                                    @if (old('role', $user->role) == $role) {{ 'selected' }} @endif>
                                                    {{ __('admin.' . ucfirst($role)) }}</option>
                                            @endforeach
                                        </select>

                                        @if ($errors->has('role'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('role') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endcan
                            <div class=" row mb-0">
                                <div class="col-md-6 offset-md-4">
                                    <button type="submit" name="editInfo" class="btn btn-primary">
                                        {{ __('admin.SaveChanges') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                @can('updatePwd', $user)
                    <div class="card">
                        <div class="card-header">
                            {{ __('admin.ChangePassword') }}
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('users.password.update', ['user' => $user->id]) }}">
                                @method('put')
                                @csrf
                                <div class=" row">
                                    <label for="current-password"
                                        class="col-md-4 col-form-label text-md-right">{{ __('admin.CurrentPassword') }}</label>
                                    <div class="col-md-6">
                                        <input id="current-password" type="password"
                                            class="form-control{{ $errors->has('current-password') ? ' is-invalid' : '' }}"
                                            name="current-password" required autofocus>

                                        @if ($errors->has('current-password'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('current-password') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class=" row">
                                    <label for="password"
                                        class="col-md-4 col-form-label text-md-right">{{ __('admin.NewPassword') }}</label>
                                    <div class="col-md-6">
                                        <input id="password" type="password"
                                            class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}"
                                            name="password" required>

                                        @if ($errors->has('password'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('password') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class=" row">
                                    <label for="password-confirm"
                                        class="col-md-4 col-form-label text-md-right">{{ __('admin.NewConfirm') }}</label>
                                    <div class="col-md-6">
                                        <input id="password-confirm" type="password" class="form-control"
                                            name="password_confirmation" required>
                                    </div>
                                </div>
                                <div class=" row mb-0">
                                    <div class="col-md-6 offset-md-4">
                                        <button type="submit" name="editPwd" class="btn btn-primary">
                                            {{ __('admin.SaveChanges') }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan
            </div>
        </div>
    </div>
@endsection
