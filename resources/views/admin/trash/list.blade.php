{{-- TRASHS --}}
@extends('layouts/layoutMaster')

@section('content')
    @php
        $itemsByType = $trash_modules->mapWithKeys(fn ($module) => [$module->type => $module->trashes()]);
        // Son işlem yapılan sekme, yoksa içinde öğe olan ilk sekme açılır.
        $activeType = session('type')
            ?: ($trash_modules->first(fn ($module) => $itemsByType[$module->type]->isNotEmpty())->type
                ?? ($trash_modules->first()->type ?? null));
    @endphp

    {{-- Page header --}}
    <div class="ya-page-header">
        <h4>{{ __('admin.Trash') }}</h4>
    </div>

    <ul class="nav nav-pills mb-3 gap-1" role="tablist">
        @foreach ($trash_modules as $module)
            <li class="nav-item" role="presentation">
                <button type="button" class="nav-link {{ $module->type === $activeType ? 'active' : '' }}"
                    data-bs-toggle="pill" data-bs-target="#trash-{{ $module->type }}" role="tab">
                    {{ $module->title }}
                    <span class="badge rounded-pill bg-label-secondary ms-1">{{ $itemsByType[$module->type]->count() }}</span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content p-0 bg-transparent shadow-none">
        @foreach ($trash_modules as $module)
            @php $items = $itemsByType[$module->type]; @endphp
            <div id="trash-{{ $module->type }}" class="tab-pane fade {{ $module->type === $activeType ? 'show active' : '' }}" role="tabpanel">
                <div class="ya-list-card card">
                    <div class="table-responsive">
                        <table class="ya-tbl">
                            <thead>
                                <tr>
                                    <th>{{ __('admin.Title') }}</th>
                                    <th style="width:140px">{{ __('admin.Author') }}</th>
                                    <th style="width:160px">{{ __('admin.DeleteDate') }}</th>
                                    <th class="col-actions" style="width:260px"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $item)
                                    <tr>
                                        <td>
                                            <span class="ya-item-title d-block">{{ $item->title }}</span>
                                            @if ($module->type === 'category')
                                                <span class="ya-item-sub">{{ $item->type === 'post_category' ? 'Yazı kategorisi' : 'Ürün kategorisi' }}</span>
                                            @endif
                                        </td>
                                        <td><span class="ya-item-sub">{{ $item->user->user_name ?? '—' }}</span></td>
                                        <td><span class="ya-item-sub" title="{{ $item->deleted_at }}">{{ $item->deleted_at->diffForHumans() }}</span></td>
                                        <td class="col-actions">
                                            <div class="d-flex align-items-center justify-content-end gap-2">
                                                @can('restore', $item)
                                                    <form method="POST" action="{{ route('trashs.recoverItem', ['type' => $module->type, 'id' => $item->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-label-primary">
                                                            <i class="ti ti-restore me-1"></i>{{ __('admin.Restore') }}
                                                        </button>
                                                    </form>
                                                @endcan
                                                @can('forceDelete', $item)
                                                    <form method="POST" action="{{ route('trashs.deleteItem', ['type' => $module->type, 'id' => $item->id]) }}"
                                                        onsubmit="return confirm('Bu öğe kalıcı olarak silinecek ve geri alınamayacak. Emin misiniz?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-label-danger">
                                                            <i class="ti ti-trash-x me-1"></i>{{ __('admin.DeletePermanently') }}
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="ya-empty">
                                                <i class="ti ti-trash ya-empty-icon"></i>
                                                <p>Çöp kutusunda {{ mb_strtolower($module->title) }} yok.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
