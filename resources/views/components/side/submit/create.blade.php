@props([
    'draftUsingStatus' => null,
    'modal' => null,
    'localeMirror' => false,
])

<div class="col-12 col-xl-12 col-md-12">
    <div class="card h-100">
        <div class="card-body">
            <div class="bg-label-primary rounded-3 text-center mb-3 pt-4">
                <img class="img-fluid" src="{{ asset('assets/img/illustrations/card-advance-sale.png') }}"
                    alt="Card girl image" width="140" />
            </div>
            <h5>{{ __('admin.Publish') }}</h5>
            <p class="card-text"><i class="fas fa-map-pin"></i>{{ __('admin.ActualStatus') }} : <span
                    class="status">{{ __('admin.NotPublishedYet') }}...</span></p>

            <div class="submit-btn">
                @if ($draftUsingStatus !== 'disabled')
                    <a id="save-draft" href="#" class="btn btn-light" role="button">{{ __('admin.SaveAsDraft') }}</a>
                @endif
                <a id="save-active" href="#" class="btn btn-primary" role="button">{{ __('admin.Publish') }}</a>
            </div>
        </div>
    </div>
</div>
