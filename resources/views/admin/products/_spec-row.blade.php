<div class="d-flex flex-wrap gap-2 align-items-center" data-repeater-row>
    <input type="text" class="form-control form-control-sm" style="flex:1 1 160px" name="specs[{{ $i }}][label]" value="{{ $s['label'] ?? '' }}" placeholder="Etiket (Tava)">
    <input type="text" class="form-control form-control-sm" style="flex:1 1 120px" name="specs[{{ $i }}][value]" value="{{ $s['value'] ?? '' }}" placeholder="Değer (25)">
    <input type="text" class="form-control form-control-sm" style="flex:0 1 110px" name="specs[{{ $i }}][unit]" value="{{ $s['unit'] ?? '' }}" placeholder="Birim (mm)">
    <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-icon btn-label-secondary" data-repeater-up title="Yukarı"><i class="ti ti-arrow-up"></i></button>
        <button type="button" class="btn btn-icon btn-label-secondary" data-repeater-down title="Aşağı"><i class="ti ti-arrow-down"></i></button>
        <button type="button" class="btn btn-icon btn-label-danger" data-repeater-remove title="Kaldır"><i class="ti ti-trash"></i></button>
    </div>
</div>
