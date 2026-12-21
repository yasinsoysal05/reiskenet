<div class="side-tag">
    <div class="card">
        <div class="col-md-12">
            <h5 class="card-header">{{ __('admin.Category') }}</h5>
            <div class="card-body">
                <select id="plPropertyType2" name="category" class="select2 form-select" data-allow-clear="true">
                    <option value=""></option>
                    @foreach ($categories as $key => $category)
                        <option value="{{ $category->id }}">
                            {{ $category->title }}
                        </option>
                        @if ($category->childs)
                            @foreach ($category->childs as $key => $child_Category)
                                <option value="{{ $child_Category->id }}">
                                    ---{{ $child_Category->title }}
                                </option>
                                @if ($child_Category->childs)
                                    @foreach ($child_Category->childs as $key => $greenChild_Category)
                                        <option value="{{ $greenChild_Category->id }}">
                                            ------{{ $greenChild_Category->title }}
                                        </option>
                                    @endforeach
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </select>
                <div class="category-add-button ">
                    <a data-toggle="collapse" href="#collapseNewCategory" role="button" aria-expanded="false"
                        aria-controls="collapseNewCategory">+ {{ __('admin.AddNewCategory') }}</a>
                </div>
                <div class="category-add-new-from collapse" id="collapseNewCategory">
                    <div class="form-group ">
                        <label for="categoryParent">{{ __('admin.Parent') }}</label>
                        <select id="categoryParent" name="categoryParent" class="select2 form-select"
                            data-allow-clear="true">
                            <option value=""></option>
                            @foreach ($categories as $key => $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->title }}
                                </option>
                                @if ($category->childs)
                                    @foreach ($category->childs as $key => $child_Category)
                                        <option value="{{ $child_Category->id }}">
                                            ---{{ $child_Category->title }}
                                        </option>
                                        @if ($child_Category->childs)
                                            @foreach ($child_Category->childs as $key => $greenChild_Category)
                                                <option value="{{ $greenChild_Category->id }}">
                                                    ------{{ $greenChild_Category->title }}
                                                </option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="categoryTitle">{{ __('admin.Title') }}</label>
                        <input id="categoryTitle" type="text" placeholder="{{ __('admin.Title') }}"
                            class="form-control{{ $errors->has('categoryTitle') ? ' is-invalid' : '' }}"
                            name="categoryTitle" value="{{ old('categoryTitle') }}">

                        @if ($errors->has('categoryTitle'))
                            <span class="invalid-feedback">
                                <strong>{{ $errors->first('categoryTitle') }}</strong>
                            </span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label for="categoryContentNew">Açıklama</label>
                        <textarea id="categoryContentNew" rows="3"
                            class="form-control"
                            placeholder="Kategori açıklaması (isteğe bağlı)"></textarea>
                    </div>
                    <input type="hidden" id="categoryType" value="{{ $type }}">
                    <input type="hidden" id="system" value="ajax">
                    <button type="button" id="submitNewCatFromCreateMethod"
                        class="btn btn-primary">{{ __('admin.Submit') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
