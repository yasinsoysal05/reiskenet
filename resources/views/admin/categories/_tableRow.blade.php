@php $depth = (int) ($category->depth ?? 0); @endphp
<tr data-id="{{ $category->id }}" class="{{ $depth ? 'ya-cat-child' : 'ya-cat-root' }}">

    {{-- drag --}}
    <td class="col-drag">
        <i class="ti ti-grip-vertical"></i>
    </td>

    {{-- title (alt kategoriler girintili, üst kategori yolu altında) --}}
    <td class="ya-cat-tree-cell">
        <div class="ya-tree-wrap d-flex align-items-start" style="padding-left:{{ $depth * 22 }}px">
            @if ($depth)
                <i class="ti ti-corner-down-right text-muted me-1" style="margin-top:2px"></i>
            @endif
            <div style="min-width:0">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    @can('update', $category)
                        <a href="{{ route('categories.edit', ['category' => $category->id]) }}"
                           class="ya-cat-name ya-item-title">{{ $category->title ?? __('admin.NoTitleDefined') }}</a>
                    @else
                        <span class="ya-cat-name">{{ $category->title ?? __('admin.NoTitleDefined') }}</span>
                    @endcan
                </div>
                @if ($depth && $category->parent)
                    <div class="ya-item-sub"><i class="ti ti-folder me-1"></i>{{ $category->parents->reverse()->pluck('title')->implode(' › ') }}</div>
                @elseif ($category->subtitle)
                    <div class="ya-item-sub">{{ $category->subtitle }}</div>
                @endif
            </div>
        </div>
    </td>

    {{-- içerik sayısı --}}
    <td><span class="ya-item-sub">{{ (int) ($category->products_count ?? 0) }}</span></td>

    {{-- author --}}
    <td><span class="ya-item-sub">{{ $category->user->user_name ?? '—' }}</span></td>

    {{-- status --}}
    <td class="col-status">
        <span class="badge {{ $category->status === 'active' ? 'bg-label-success' : 'bg-label-warning' }}">
            {{ $category->status === 'active' ? __('admin.Active') : __('admin.Draft') }}
        </span>
    </td>

    {{-- meta --}}
    <td class="col-meta">
        @if($category->meta && $category->meta->title && $category->meta->description && $category->meta->keywords)
            <span class="badge bg-label-success">{{ __('admin.Strongest') }}</span>
        @elseif($category->meta && $category->meta->description && $category->meta->keywords)
            <span class="badge bg-label-warning">{{ __('admin.Average') }}</span>
        @else
            <span class="badge bg-label-danger">{{ __('admin.Weakest') }}</span>
        @endif
    </td>

    {{-- actions --}}
    <td class="col-actions">
        <div class="d-flex align-items-center justify-content-end gap-1">
            @can('update', $category)
                <a href="{{ route('categories.edit', ['category' => $category->id]) }}"
                    class="btn btn-sm btn-icon ya-btn-icon-sm text-primary" title="{{ __('admin.Edit') }}">
                    <i class="ti ti-pencil"></i>
                </a>
            @endcan
            <div class="d-inline-block">
                <a href="javascript:;" class="btn btn-sm btn-icon ya-btn-icon-sm dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                    <i class="ti ti-dots-vertical text-muted"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end m-0">
                    <li>
                        <a href="{{ url($category->link()) }}" target="_blank" class="dropdown-item">
                            <i class="ti ti-external-link me-2"></i>Sitede gör
                        </a>
                    </li>
                    @can('create', App\Models\Category::class)
                        <li>
                            <a href="{{ route('categories.create', ['type' => $category->type, 'parent_id' => $category->id]) }}" class="dropdown-item">
                                <i class="ti ti-subtask me-2"></i>Alt kategori ekle
                            </a>
                        </li>
                    @endcan
                    <li><hr class="dropdown-divider m-0"></li>
                    <li>
                        @can('archive', $category)
                            <form method="POST" action="{{ route('categories.destroy', ['category' => $category->id]) }}">
                                @method('DELETE') @csrf
                                <button class="dropdown-item text-danger delete-record">
                                    <i class="ti ti-trash me-2"></i>{{ __('admin.Delete') }}
                                </button>
                            </form>
                        @else
                            <button class="dropdown-item text-danger disabled" disabled>
                                <i class="ti ti-trash me-2"></i>{{ __('admin.Delete') }}
                            </button>
                        @endcan
                    </li>
                </ul>
            </div>
        </div>
    </td>
</tr>
