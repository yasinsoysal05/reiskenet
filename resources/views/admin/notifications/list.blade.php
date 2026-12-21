{{-- PAGES --}}
@extends('layouts/layoutMaster')

@section('content')
    <div class="container-fluid notifications">
        <div class="title">
            <h1>{{ __('admin.Notifications') }}</h1>
            <button type="button" href="{{ route('markAllAsRead') }}" class="btn btn-outline-primary float-right">Tüm bildirimleri okundu işaretle</button>
        </div>
        <div class="panel">
            <div class="row">
                <div class="col-xl-12">
                    @if (count($notifications))
                        @foreach ($notifications as $notif)
                            <div class="notif-item {{ !$notif->read_at ? 'unread' : '' }}">
                                @if ($notif->type == 'App\Notifications\NewContact')
                                    <a href="{{ route('handleNotification', ['id' => $notif->id]) }}">
                                        <div class="notif-icon">
                                            <i class="fas fa-envelope"></i>
                                        </div>
                                        <div class="notif-info">
                                            <span><b>{{ $notif->data['full_name'] }}</b> adlı kişiden yeni bir mesajınız var:</span>
                                            <span class="notification-title">"{{ $notif->data['subject'] }}"</span>
                                            <span class="notif-date">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                    </a>
                                @elseif($notif->type == 'App\Notifications\PageNotification')
                                    <a href="{{ route('handleNotification', ['id' => $notif->id]) }}">
                                        <div class="notif-icon">
                                            <i class="fas fa-file-alt"></i>
                                        </div>
                                        <div class="notif-info">
                                            <span><b>{{ $notif->data['username'] }}</b> yeni bir sayfa oluşturdu:</span>
                                            <span class="notification-title">"{{ $notif->data['title'] }}"</span>
                                            <span class="notif-date">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                    </a>
                                @elseif($notif->type == 'App\Notifications\PostNotification')
                                    <a href="{{ route('handleNotification', ['id' => $notif->id]) }}">
                                        <div class="notif-icon">
                                            <i class="fas fa-newspaper"></i>
                                        </div>
                                        <div class="notif-info">
                                            <span><b>{{ $notif->data['username'] }}</b> yeni bir yazı oluşturdu:</span>
                                            <span class="notification-title">"{{ $notif->data['title'] }}"</span>
                                            <span class="notif-date">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                    </a>
                                @elseif($notif->type == 'App\Notifications\ImportedData')
                                    <div class="notif-icon">
                                        <i class="fas fa-file-import"></i>
                                    </div>
                                    <div class="notif-info">
                                        <span>Veriler güncellendi:</span>
                                        @if (count($notif->data['no_stock']))
                                            <span class="notification-title">{{ count($notif->data['no_stock']) }} ürün stokta yok!</span>
                                        @else
                                            <span class="notification-title">Yeni uyarı yok</span>
                                        @endif
                                        <span class="notif-date">{{ $notif->created_at->diffForHumans() }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <span>Bildirim bulunmuyor...</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
