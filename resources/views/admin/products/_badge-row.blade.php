<div class="d-flex flex-wrap gap-2 align-items-center" data-repeater-row>
    <select class="form-select form-select-sm" style="flex:0 1 190px" name="badges[{{ $i }}][icon]">
        @foreach (\App\Models\Product::BADGE_ICONS as $icon => $label)
            <option value="{{ $icon }}" @selected(($b['icon'] ?? 'check') === $icon)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="text" class="form-control form-control-sm" style="flex:1 1 240px" name="badges[{{ $i }}][label]" value="{{ $b['label'] ?? '' }}" placeholder="CE Sertifikalı">
    <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-icon btn-label-secondary" data-repeater-up title="Yukarı"><i class="ti ti-arrow-up"></i></button>
        <button type="button" class="btn btn-icon btn-label-secondary" data-repeater-down title="Aşağı"><i class="ti ti-arrow-down"></i></button>
        <button type="button" class="btn btn-icon btn-label-danger" data-repeater-remove title="Kaldır"><i class="ti ti-trash"></i></button>
    </div>
</div>
