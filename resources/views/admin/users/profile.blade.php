{{-- USERS --}}
@extends('layouts/layoutMaster')

@section('content')
    <div class="container">
        <div class="row justify-content-center profile">
            <div class="col-md-8">
                <div class="header">
                    <div class="user-icon">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="info-nav">
                    <div class=" float-right ">
                        <a class="btn btn-danger" href="{{ route('logout') }}"><i class="fas fa-sign-out-alt"></i>
                            {{ __('admin.Logout') }}</a>
                    </div>
                    <div class=" float-right mr-4">
                        <a class="btn btn-primary" href="{{ route('users.edit', ['user' => $me->id]) }}"><i
                                class="far fa-edit"></i> {{ __('admin.EditUser') }}</a>
                    </div>
                </div>
                <div class="content">
                    <div class="profil-form">
                        <div class="form-row justify-content-center">
                            <div class="form-group col-md-4">
                                <label for="user_name">{{ __('admin.UserName') }}</label>
                                <input type="text" class="form-control" id="user_name"
                                    placeholder="{{ __('admin.UserName') }}" value="{{ $me->user_name }}" disabled>
                            </div>
                        </div>
                        <div class="form-row justify-content-center">
                            <div class="form-group col-md-4">
                                <label for="email">{{ __('admin.Email') }}</label>
                                <input type="email" class="form-control" id="email"
                                    placeholder="{{ __('admin.Email') }}" value="{{ $me->email }}" disabled>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
