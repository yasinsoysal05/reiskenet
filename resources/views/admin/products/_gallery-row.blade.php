<div class="border rounded p-2 d-flex flex-wrap gap-2 align-items-center" data-repeater-row>
    <div style="flex:2 1 320px">@include('admin.products._image-input', ['name' => "gallery[$i][image]", 'value' => $g['image'] ?? ''])</div>
    <input type="text" class="form-control form-control-sm" style="flex:2 1 220px" name="gallery[{{ $i }}][alt]" value="{{ $g['alt'] ?? '' }}" placeholder="Alt metin (görselde ne var?)">
    <input type="number" class="form-control form-control-sm" style="width:84px" name="gallery[{{ $i }}][width]" value="{{ $g['width'] ?? '' }}" placeholder="Gen." data-w title="Genişlik (px)">
    <input type="number" class="form-control form-control-sm" style="width:84px" name="gallery[{{ $i }}][height]" value="{{ $g['height'] ?? '' }}" placeholder="Yük." data-h title="Yükseklik (px)">
    <label class="form-check mb-0 small"><input type="checkbox" class="form-check-input" name="gallery[{{ $i }}][photo]" value="1" @checked(! empty($g['photo']))> Fotoğraf</label>
    <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-icon btn-label-secondary" data-repeater-up title="Yukarı"><i class="ti ti-arrow-up"></i></button>
        <button type="button" class="btn btn-icon btn-label-secondary" data-repeater-down title="Aşağı"><i class="ti ti-arrow-down"></i></button>
        <button type="button" class="btn btn-icon btn-label-danger" data-repeater-remove title="Kaldır"><i class="ti ti-trash"></i></button>
    </div>
</div>
