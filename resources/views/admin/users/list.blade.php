{{-- USERS --}}
@extends('layouts/layoutMaster')


@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-rowgroup-bs5/rowgroup.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/@form-validation/umd/styles/index.min.css') }}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/moment/moment.js') }}"></script>
@endsection

@section('page-script')
    <script src="{{ asset('js/table-datatable.js') }}"></script>
@endsection
@section('content')
    <div class="container-fluid product">

        <!-- components -->
        <x-modal.delete-confirm />
        <div class="row">
            <div class="col-md-10 py-3 mb-2">
                <h4 class="">
                    <span class="text-muted fw-light"> {{ __('admin.Users') }}/</span> {{ __('admin.Users') }}
                </h4>
            </div>
            <div class="col-md-2 py-3 mb-2">
                <a href="{{ route('users.create') }}" class="btn btn-primary waves-effect waves-light"><i
                        class="ti ti-plus me-sm-1"></i>{{ __('admin.NewUser') }}</a>
            </div>
        </div>
        <div class="card">
            <div class="card-datatable table-responsive pt-0">
                <table class="datatables-basic table">
                    <thead>
                        <tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th scope="col">{{ __('admin.UserName') }}</th>
                            <th scope="col">{{ __('admin.Email') }}</th>
                            <th scope="col">{{ __('admin.Role') }}</th>
                            <th></th>
                            <th></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($users) >= 1)
                            @foreach ($users as $user)
                                <tr class="odd">
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <th scope="row">
                                        <i class="fas fa-user text-user"></i>
                                        @can('update', $user)
                                            <a
                                                href="{{ route('users.edit', ['user' => $user->id]) }}">{{ $user->user_name }}</a>
                                        @endcan
                                        @cannot('update', $user)
                                            {{ $user->user_name }}
                                        @endcannot
                                    </th>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @if ($user->role == 'editor')
                                            <span>{{ $user->role }} <i class="fas fa-user-edit"></i></span>
                                        @elseif($user->role == 'manager')
                                            <span>{{ $user->role }} <i class="fas fa-user-tie"></i></span>
                                        @elseif($user->role == 'admin')
                                            <span>{{ $user->role }} <i class="fas fa-user-shield"></i></span>
                                        @elseif($user->role == 'owner')
                                            <span>{{ $user->role }} <i class="fas fa-user-shield"></i></span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-inline-block"><a href="javascript:;"
                                                class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                                data-bs-toggle="dropdown"><i
                                                    class="text-primary ti ti-dots-vertical"></i></a>
                                            <ul class="dropdown-menu dropdown-menu-end m-0">
                                                <div class="dropdown-divider">
                                                </div>
                                                <li> @can('archive', $user)
                                                        <form   method="POST"
                                                            action="{{ route('users.destroy', ['user' => $user->id]) }}"
                                                            class="form-inline">
                                                            @method('DELETE')
                                                            @csrf
                                                            <button name="delete_modal"
                                                                class="delete dropdown-item text-danger delete-record"
                                                                title="{{ __('admin.Delete') }}">{{ __('admin.Delete') }}</button>
                                                        </form>
                                                    @endcan
                                                    @cannot('archive', $user)
                                                       <form method="POST"
                                                        action="{{ route('users.destroy', ['user' => $user->id]) }}"
                                                        class="d-inline">
                                                        @method('DELETE')
                                                        @csrf
                                                        <button type="submit" name="delete_modal"
                                                            class="dropdown-item text-danger delete-record">
                                                            <i class="ti ti-trash me-2"></i>{{ __('admin.Delete') }}
                                                        </button>
                                                    </form>
                                                    @endcannot
                                                </li>
                                            </ul>
                                        </div>
                                        <a @can('update', $user) href="{{ route('users.edit', ['user' => $user->id]) }}" @endcan
                                            @cannot('update', $user) {{ 'disabled' }} @endcannot
                                            title="{{ __('admin.Edit') }}" class="btn btn-sm btn-icon item-edit"><i
                                                class="text-primary ti ti-pencil"></i>
                                        </a>

                                    </td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    @endsection
