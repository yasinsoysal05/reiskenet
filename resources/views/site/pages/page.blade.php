{{-- Blok tabanlı sayfa (ana sayfa, kurumsal sayfalar, Ürünler, Blog listesi) ve ürün kategorisi. --}}
@extends('site.layout')

@section('content')
{!! app(\App\Services\BlockService::class)->renderBlocks($blocks, 'frontend', $ctx) !!}
@endsection
