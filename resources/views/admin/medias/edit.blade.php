{{-- MEDIAS --}}
@extends('layouts/layoutMaster')

@section('content')
    <div class="container-fluid edit media-edit">

        <!-- components -->
        <x-modal.media />

        <div class="title">
            <h3>{{ __('admin.EditMedia') }}</h3>
        </div>
        <div class="row">
            <div class="col-xl-9">    
                <form id="edit" method="POST" action="{{ route('medias.update', ['media' => $media->id]) }}"  enctype="multipart/form-data">
                    @method('put')
                    @csrf
                    <div class="content-panel">
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label for="title">{{ __('admin.Title') }}</label>
                                <input id="title" type="text" placeholder="{{ __('admin.Title') }}" class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}" name="title" value="{{ $media->title }}" required autofocus>

                                @if ($errors->has('title'))
                                    <span class="invalid-feedback">
                                        <strong>{{ $errors->first('title') }}</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="media-view mb-3">
                                <img src="{{$media->image}}">
                            </div>
                            <div class="form-group col-md-12">
                                <label for="caption">{{ __('admin.Caption') }}</label>
                                <input id="caption" type="text" placeholder="{{ __('admin.Caption') }}" class="form-control{{ $errors->has('caption') ? ' is-invalid' : '' }}" name="caption" value="{{ $media->caption }}" required autofocus>

                                @if ($errors->has('caption'))
                                    <span class="invalid-feedback">
                                        <strong>{{ $errors->first('caption') }}</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="form-group col-md-12">
                                <label for="alttext">{{ __('admin.AlternativeText') }}</label>
                                <input id="alttext" type="text" placeholder="{{ __('admin.AlternativeText') }}" class="form-control{{ $errors->has('alttext') ? ' is-invalid' : '' }}" name="alttext" value="{{ $media->alttext }}" required autofocus>

                                @if ($errors->has('alttext'))
                                    <span class="invalid-feedback">
                                        <strong>{{ $errors->first('alttext') }}</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="form-group col-md-12">
                                <label for="content">{{ __('admin.Content') }}</label>
                                <textarea placeholder="{{ __('admin.Content') }}" class="form-control{{ $errors->has('content') ? ' is-invalid' : '' }}" name="content"  required>{{ $media->description }}</textarea>
            
                                @if ($errors->has('content'))
                                    <span class="invalid-feedback">
                                        <strong>{{ $errors->first('content') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-xl-3">
                <div class="side-submit">
                    <div class="card">
                        <h5 class="card-header">{{ __('admin.Publish') }}</h5>
                        <div class="card-body">
                        <p class="card-text"><i class="fas fa-calendar-alt"></i></i>{{ __('admin.UploadedOn') }} : <span class="status">{{ $media->created_at->diffForHumans() }}</span></p>
                        <div class="form-group row justify-content-between">
                            <label for="url" class="col-sm-2 col-form-label">URL</label>
                            <div class="col-sm-10">
                            <input type="text"  readonly class="form-control" id="url" value="{{ $media->image }}">
                            </div>
                        </div>
                        <p class="card-text">{{ __('admin.FileName') }} : <span class="info">{{ $media->name }}</span></p>
                        <p class="card-text">{{ __('admin.FileType') }} : <span class="info">{{ $media->type }}</span></p>
                        <p class="card-text">{{ __('admin.FileSize') }} : <span class="info">{{ $media->size }}</span></p>
                        <p class="card-text">{{ __('admin.Dimensions') }} : <span class="info">{{ $media->width." x ".$media->height }}</span></p>
                    </div>
                    <div class="card-footer submit-btn d-block" data-form="listForm">
                        {{-- admin.js submitting --}}
                        <form id="delete-media" method="POST" action="{{ route('medias.destroy', ['media' => $media->id]) }}" class="form-inline">
                            @method('DELETE')
                            @csrf
                            <button name="delete_modal" href="" class="btn btn-danger delete">{{ __('admin.DeletePermanently') }}</button>
                        </form>
                        <a id="update-active" href="" class="btn btn-primary float-right">{{ __('admin.Update') }}</a>
                        <a href="{{ route('medias.download', ['media' => $media->id]) }}" class="btn btn-primary float-right download" target="_blank"><i class="fas fa-file-download"></i> {{ __('admin.Download') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection