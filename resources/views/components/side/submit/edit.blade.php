<div class="col-12 col-xl-12 col-md-12">
    <div class="card h-100">
        <div class="card-body">
            <div class="bg-label-primary rounded-3 text-center mb-3 pt-4">
                <img class="img-fluid" src="{{ asset('assets/img/illustrations/girl-with-laptop.png') }}"
                    alt="Card girl image" width="140" />
            </div>
            <h5>{{ __('admin.Publish') }}</h5>
            <p class="small">
            <p class="card-text">{{ __('admin.ActualStatus') }} : <span
                    class="status">{{ $status == 'active' ? __('admin.Published') : __('admin.Draft') }}</span></p>
            </p>
            <div class="row mb-3 g-3">
                <div class="col-12">
                    <div class="d-flex">
                        <div class="avatar flex-shrink-0 me-2">
                            <span class="avatar-initial rounded bg-label-primary"><i
                                    class="ti ti-calendar-event ti-md"></i></span>
                        </div>
                        <div>
                            <h6 class="mb-0 text-nowrap">{{ $item->created_at }}</h6>
                            <small>Oluşturma Tarihi</small>
                        </div>

                    </div>
                </div>
                <div class="col-12">
                    <div class="d-flex">
                        <div class="avatar flex-shrink-0 me-2">
                            <span class="avatar-initial rounded bg-label-primary"><i
                                    class="ti ti-clock ti-md"></i></span>
                        </div>
                        <div>
                            <h6 class="mb-0 text-nowrap">{{ $item->updated_at }}</h6>
                            <small>Son Güncelleme</small>
                        </div>
                    </div>
                </div>
            </div>


            <div class="submit-btn">
                @if ($draftUsingStatus !== 'disabled')
                    <a id="update-draft" class="btn btn-light">{{ __('admin.SaveAsDraft') }}</a>
                @endif
                <a id="update-active" class="btn btn-primary">{{ __('admin.Publish') }}</a>
            </div>
        </div>
    </div>
</div>
