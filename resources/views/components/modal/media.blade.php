<!-- Media Modal -->
<div class="modal fade" id="media-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-8 media-preview">
                           <img class ="media-img-view" src="">
                        </div>
                        <div class="col-md-4 media-info">
                            <div class="media-hard-info">
                                <div class="info"><strong> {{ __('admin.FileName') }}:</strong>
                                    <span class="file-name"></span>
                                </div>
                                <div class="info"><strong> {{ __('admin.FileType') }}:</strong>
                                    <span class="file-type"></span>
                                </div>
                                <div class="info"><strong> {{ __('admin.UploadedOn') }}:</strong> 
                                    <span class="file-date"></span>
                                </div>
                                <div class="info"><strong> {{ __('admin.FileSize') }}:</strong> 
                                    <span class="file-size"></span>
                                </div>
                                <div class="info"><strong>{{ __('admin.Dimensions') }}:</strong>
                                    <span class="file-dim"></span>
                                </div>
                            </div>
                            <div class="media-input-info">
                                <form id="modal-media-saving" method="POST" action="" >
                                    @method('put')
                                    @csrf
                                    <div class="form-group row justify-content-between">
                                        <label for="url" class="col-sm-3 col-form-label">{{ __('admin.Url') }}</label>
                                        <div class="col-sm-9">
                                            <input type="text"  readonly class="form-control" id="url" value="">
                                        </div>
                                    </div>
                                    <div class="form-group row justify-content-between">
                                        <label for="title" class="col-sm-3 col-form-label">{{ __('admin.Title') }}</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control media-url" id="title" name="title" placeholder="">
                                        </div>
                                    </div>
                                    <div class="form-group row justify-content-between">
                                        <label for="caption" class="col-sm-3 col-form-label">{{ __('admin.Caption') }}</label>
                                        <div class="col-sm-9 ">
                                            <input type="text" class="form-control" id="caption" name="caption" placeholder="">
                                        </div>
                                    </div>
                                    <div class="form-group row justify-content-between">
                                        <label for="alt-text" class="col-sm-3 col-form-label"> {{ __('admin.AltText') }}</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" id="alt-text" name="alttext" placeholder="">
                                        </div>
                                    </div>
                                    <div class="form-group row justify-content-between">
                                        <label for="description" class="col-sm-3 col-form-label">{{ __('admin.Description') }}</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" id="description" name="content" placeholder="">
                                        </div>
                                    </div>
                                    <div class="form-group row justify-content-between">
                                        <label for="author" class="col-sm-3 col-form-label"> {{ __('admin.UploadedBy') }}</label>
                                        <div class="col-sm-9">
                                            <input type="text" readonly class="form-control-plaintext" id="author" placeholder="">
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="media-links" data-form="listForm">
                                <a href="javascript:void(0);" target="_blank" class="attachment-media">{{ __('admin.ViewAttachmentFile') }}</a> | 
                                <a href="javascript:void(0);" target="_blank" class="download-media">{{ __('admin.Download') }}</a> | 
                                <a href="javascript:void(0);" target="_blank" class="edit-media"> {{ __('admin.EditMoreDetails') }}</a> | 
                                <form id="delete-media" method="POST" action="" class="form-inline">
                                        @method('DELETE')
                                        @csrf
                                    <a href="javascript:void(0);" id="delete-media" name="delete_modal" class="delete delete-media"> {{ __('admin.Delete') }}</a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="process-saving d-none">
                    <i class="fas fa-spinner fa-spin"></i><span class="float-right">{{ __('admin.Saving') }}</span>
                </div>
                <div class="process-saved d-none">
                    <span class="float-right badge badge-success">{{ __('admin.Saved') }}</span>
                </div>
                <div class="process-error d-none">
                    <i class="fas fa-times"></i><span class="float-right">{{ __('admin.SavingError') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

