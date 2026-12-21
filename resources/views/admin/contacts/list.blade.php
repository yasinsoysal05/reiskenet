{{-- CONTACTS --}}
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

@section('content')
    <div class="container-fluid post">
        <!-- components -->
        <x-modal.delete-confirm />

        <div class="row">
            <div class="col-md-10 py-3 mb-2">
                <h4 class="">
                    <span class="text-muted fw-light">Formlar /</span> {{ __('admin.contacts') }}
                    @if (! empty($filter))
                        <span class="badge bg-label-primary ms-2 align-middle">{{ $filter }} <a href="{{ route('contacts.index') }}" class="ms-1 text-reset" title="Süzgeci kaldır"><i class="ti ti-x"></i></a></span>
                    @endif
                    @if ($contacts->whereNull('read_at')->count() > 0)
                        <span class="badge bg-label-danger ms-2 align-middle">{{ $contacts->whereNull('read_at')->count() }} okunmamış</span>
                    @endif
                </h4>
            </div>
            <div class="col-md-2 py-3 mb-2 text-end">
                <a href="{{ route('contacts.export.csv') }}" class="btn btn-label-primary">
                    <i class="ti ti-file-export me-1"></i>
                    {{ __('admin.Export') }} CSV
                </a>
            </div>
        </div>
        <div class="card">
            <div class="card-datatable table-responsive pt-0">
                <table class="datatables-contacts table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>ID</th>
                            <th>{{ __('admin.SenderInformations') }}</th>
                            <th>{{ __('admin.Email') }}</th>
                            <th>{{ __('admin.Phone') }}</th>
                            <th>{{ __('admin.ContactFormSourceLabel') }}</th>
                            <th>Ürün</th>
                            <th>Firma</th>
                            <th>{{ __('admin.DateSubmitted') }}</th>
                            <th>{{ __('admin.Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($contacts) >= 1)
                            @foreach ($contacts as $contact)
                                <tr @class(['fw-semibold' => ! $contact->read_at])>
                                    <td></td>
                                    <td>{{ $contact->id }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="{{ route('contacts.show', ['contact' => $contact->id]) }}" class="fw-semibold text-heading">{{ $contact->full_name }}</a>
                                            @unless ($contact->read_at)<span class="badge bg-danger rounded-pill">Yeni</span>@endunless
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
                                    </td>
                                    <td>{{ $contact->phone_number ?? '-' }}</td>
                                    <td>{{ $contact->form_source_label }}</td>
                                    <td>{{ $contact->subject ?: '—' }}</td>
                                    <td>{{ $contact->company ?: '—' }}</td>
                                    <td data-sort="{{ $contact->created_at->timestamp }}">
                                        <span class="text-nowrap">{{ $contact->created_at->setTimezone('Europe/Istanbul')->format('d/m/Y H:i') }}</span>
                                        <small class="text-muted d-block">{{ $contact->created_at->setTimezone('Europe/Istanbul')->diffForHumans(\Carbon\Carbon::now('Europe/Istanbul')) }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-block">
                                            <a href="javascript:;"
                                                class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                                data-bs-toggle="dropdown">
                                                <i class="text-primary ti ti-dots-vertical"></i>
                                            </a>
                                            <ul class="dropdown-menu dropdown-menu-end m-0">
                                                <li>
                                                    @can('show', $contact)
                                                        <a href="{{ route('contacts.show', ['contact' => $contact->id]) }}"
                                                            class="dropdown-item">
                                                            <i class="ti ti-eye me-2"></i>{{ __('admin.Show') }}
                                                        </a>
                                                    @endcan
                                                </li>
                                                <li>
                                                    <div class="dropdown-divider"></div>
                                                </li>
                                                <li>
                                                    <form method="POST"
                                                        action="{{ route('contacts.destroy', ['contact' => $contact->id]) }}"
                                                        class="d-inline">
                                                        @method('DELETE')
                                                        @csrf
                                                        <button type="submit" name="delete_modal"
                                                            class="dropdown-item text-danger delete-record">
                                                            <i class="ti ti-trash me-2"></i>{{ __('admin.Delete') }}
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="10" class="text-center text-muted py-5">Henüz form gönderilmedi.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
@endsection
