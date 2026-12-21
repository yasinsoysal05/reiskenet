<!-- Confirm Modal For Delete -->
<div class="modal " id="confirm" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('admin.ConfirmTitle') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                {{ __('admin.ConfirmMessage') }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('admin.Cancel') }}</button>
                <button type="button" class="btn btn-primary" id="delete-btn">{{ __('admin.Confirm') }}</button>
            </div>
        </div>
    </div>
</div>
