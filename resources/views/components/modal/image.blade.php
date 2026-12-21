@props(['module' => 'pages'])

@include('components.block-assets')

@once
{{-- MODERN IMAGE MODAL --}}
<div class="modal fade" id="image-modal" tabindex="-1" role="dialog" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <!-- Modern Header -->
            <div class="modal-header bg-gradient-primary text-white">
                <div class="d-flex align-items-center">
                    <i class="fas fa-images me-2"></i>
                    <h5 class="modal-title mb-0" id="imageModalLabel">Resim Galerisi</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>

            <div class="modal-body p-0">
                <div class="container-fluid">
                    <div class="row g-0" style="min-height: 70vh;">
                        <!-- Left Sidebar - Upload & Search -->
                        <div class="col-lg-2 border-end bg-light">
                            <div class="p-3 h-100 overflow-auto">
                                <!-- Upload Section -->
                                <div class="upload-section mb-4">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-cloud-upload-alt me-2"></i>Resim Yükle
                                    </h6>
                                    <div class="upload-area" id="upload-area">
                                        <div class="upload-content">
                                            <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                            <p class="text-muted small mb-2">Resim dosyasını buraya sürükleyin</p>
                                            <p class="text-muted small mb-2">veya</p>
                                            <button class="btn btn-primary btn-sm"
                                                onclick="document.getElementById('image-input').click()">
                                                <i class="fas fa-folder-open me-1"></i>Dosya Seç
                                            </button>
                                        </div>
                                        <input type="file" class="d-none" id="image-input" accept="image/*" multiple>
                                    </div>

                                    <!-- Upload Progress -->
                                    <div id="upload-progress" class="mt-3 d-none">
                                        <div class="progress">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated"
                                                role="progressbar" style="width: 0%"></div>
                                        </div>
                                        <small class="text-muted mt-1 d-block">Yükleniyor...</small>
                                    </div>
                                </div>

                                <!-- Search Section -->
                                <div class="search-section mb-4">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-search me-2"></i>Ara
                                    </h6>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white">
                                            <i class="fas fa-search text-muted"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="image-search"
                                            placeholder="Resim ara...">
                                        <button class="btn btn-outline-secondary" type="button" id="clear-search"
                                            title="Temizle">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Filters Section -->
                                <div class="filters-section mb-4">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-filter me-2"></i>Filtreler
                                    </h6>

                                    <!-- Sort Filter -->
                                    <div class="mb-3">
                                        <label class="form-label small">Sıralama:</label>
                                        <select class="form-select form-select-sm" id="sort-filter">
                                            <option value="created_at_desc">En Yeni</option>
                                            <option value="created_at_asc">En Eski</option>
                                            <option value="title_asc">Başlık A-Z</option>
                                            <option value="title_desc">Başlık Z-A</option>
                                            <option value="size_desc">Boyut (Büyük)</option>
                                            <option value="size_asc">Boyut (Küçük)</option>
                                        </select>
                                    </div>

                                    <!-- Per Page Filter -->
                                    <div class="mb-3">
                                        <label class="form-label small">Sayfa Başına:</label>
                                        <select class="form-select form-select-sm" id="per-page-filter">
                                            <option value="12">12 Resim</option>
                                            <option value="24">24 Resim</option>
                                            <option value="48">48 Resim</option>
                                            <option value="96">96 Resim</option>
                                        </select>
                                    </div>
                                </div>


                                <!-- Quick Stats -->
                                <div class="stats-section">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-chart-bar me-2"></i>İstatistikler
                                    </h6>
                                    <div class="row text-center g-2">
                                        <div class="col-6">
                                            <div class="stat-item">
                                                <div class="stat-number" id="total-images">0</div>
                                                <div class="stat-label small">Toplam</div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="stat-item">
                                                <div class="stat-number" id="selected-count">0</div>
                                                <div class="stat-label small">Seçili</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Main Content - Gallery -->
                        <div class="col-lg-7">
                            <div class="gallery-container h-100 d-flex flex-column">
                                <!-- Gallery Header -->
                                <div class="gallery-header p-3 border-bottom bg-white flex-shrink-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Resimler</h6>
                                            <small class="text-muted" id="gallery-info">Yükleniyor...</small>
                                        </div>
                                        <div class="gallery-actions">
                                            <button class="btn btn-outline-primary btn-sm me-2" id="select-all-btn">
                                                <i class="fas fa-check-square me-1"></i>Tümünü Seç
                                            </button>
                                            <button class="btn btn-outline-secondary btn-sm me-2"
                                                id="deselect-all-btn">
                                                <i class="fas fa-square me-1"></i>Seçimi Kaldır
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm" id="delete-selected-btn"
                                                style="display: none;">
                                                <i class="fas fa-trash me-1"></i>Seçilenleri Sil
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Gallery Content -->
                                <div class="gallery-content flex-grow-1 p-3" id="image-gallery">
                                    <!-- Images will be loaded here -->
                                </div>

                                <!-- Pagination -->
                                <div class="gallery-pagination p-3 border-top bg-white flex-shrink-0"
                                    id="pagination-container">
                                    <!-- Pagination will be loaded here -->
                                </div>
                            </div>
                        </div>

                        <!-- Right Sidebar - Details -->
                        <div class="col-lg-3 border-start">
                            <div class="p-3 h-100 d-flex flex-column">
                                <!-- Selected Image Details -->
                                <div id="image-details" class="d-none h-100">
                                    <div id="image-details-single">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-info-circle me-2"></i>Resim Detayları
                                        </h6>

                                        <div class="selected-image-preview mb-3">
                                            <img id="detail-image" src="" alt=""
                                                class="img-fluid rounded shadow-sm w-100"
                                                style="max-height: 200px; object-fit: cover;">
                                        </div>

                                        <div class="image-details-form">
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Başlık:</label>
                                                <input type="text" class="form-control form-control-sm"
                                                    id="detail-title" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Alt Metin:</label>
                                                <input type="text" class="form-control form-control-sm"
                                                    id="detail-alt" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Altyazı:</label>
                                                <input type="text" class="form-control form-control-sm"
                                                    id="detail-caption" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Açıklama:</label>
                                                <textarea class="form-control form-control-sm" id="detail-description" rows="3" readonly
                                                    style="resize: none;"></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">URL:</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" class="form-control" id="detail-url" readonly>
                                                    <button class="btn btn-outline-secondary" type="button"
                                                        onclick="copyToClipboard('detail-url')">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="image-details-multi" class="d-none">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-images me-2"></i>Seçili Resimler (<span id="multi-select-count">0</span>)
                                        </h6>
                                        <div id="image-details-multi-grid" class="selected-images-grid mb-3 d-flex flex-wrap gap-2"></div>
                                        <div class="alert alert-info p-2 small mb-0">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Seçimi kaldırmak için görsele tekrar tıklayın veya “Seçimi Kaldır” kullanın.
                                        </div>
                                    </div>
                                </div>

                                <!-- No Selection Message -->
                                <div id="no-selection"
                                    class="text-center text-muted d-flex flex-column justify-content-center align-items-center h-100">
                                    <i class="fas fa-hand-pointer fa-3x mb-3"></i>
                                    <p>Bir resim seçin</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hidden inputs for compatibility with old system -->
            <input type="hidden" id="select-image" value="">
            
            <!-- Hidden select-image-link for old system compatibility -->
            <button type="button" id="select-image-link" style="display: none;"></button>
            
            <!-- Modern Footer -->
            <div class="modal-footer bg-light">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <div class="footer-info">
                        <small class="text-muted" id="footer-info">Resim seçin</small>
                    </div>
                    <div class="footer-actions">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>İptal
                        </button>
                        <button type="button" class="btn btn-primary" id="select-image-btn" disabled>
                            <i class="fas fa-check me-2"></i><span id="select-image-btn-label">Resmi Seç</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const statusSet = @json(__('admin.media_field_status_set'));
        const statusEmpty = @json(__('admin.media_field_status_empty'));
        const mediaPreviewPairs = [
            ['cover-preview', 'delete-cover-image', 'cover-preview-empty'],
            ['detail-preview', 'delete-detail-image', 'detail-preview-empty'],
            ['banner-preview', 'delete-banner-image', 'banner-preview-empty'],
        ];

        window.syncYaMediaPreviewField = function (previewId, deleteId, emptyId) {
            const preview = document.getElementById(previewId);
            const del = document.getElementById(deleteId);
            const empty = document.getElementById(emptyId);
            const card = preview?.closest('.ya-media-field');
            const badge = card?.querySelector('[data-media-status]');
            const src = (preview?.getAttribute('src') || '').trim();
            const has = !!(preview && src !== '' && !preview.classList.contains('d-none'));

            if (empty) {
                empty.classList.toggle('d-none', has);
            }
            if (del) {
                del.classList.toggle('d-none', !has);
            }
            if (badge) {
                badge.textContent = has ? statusSet : statusEmpty;
                badge.className = 'badge shrink-0 ' + (has ? 'bg-label-success' : 'bg-label-secondary');
            }
            card?.classList.toggle('is-filled', has);
        };

        window.syncYaMediaPreviewFields = function () {
            mediaPreviewPairs.forEach(function (pair) {
                window.syncYaMediaPreviewField(pair[0], pair[1], pair[2]);
            });
        };
    })();

    // ENHANCED IMAGE MODAL MANAGER
    class ImageModalManager {
        constructor() {
            if (ImageModalManager.instance) {
                return ImageModalManager.instance;
            }
            ImageModalManager.instance = this;

            this.currentPage = 1;
            this.isLoading = false;
            this.selectedImages = new Set(); // Multiple selection support
            this.searchQuery = '';
            this.sortBy = 'newest';
            this.perPage = 12;
            this.initialized = false;
            this.eventListeners = [];
            this.totalImages = 0;

            this.init();
        }

        normalizeImageId(imageId) {
            if (imageId === null || imageId === undefined || imageId === '') {
                return null;
            }

            return String(imageId);
        }

        allowsMultiSelection() {
            const dtype = window.currentImageDataType || '';
            return false;
        }

        isImageSelected(imageId) {
            const id = this.normalizeImageId(imageId);
            return id !== null && this.selectedImages.has(id);
        }

        init() {
            if (this.initialized) return;
            this.initialized = true;
            this.setupEventListeners();
            this.setupDragAndDrop();
            this.setupPaginationListeners();
        }

        setupPaginationListeners() {
            if (this.paginationListenerBound) return;
            const container = document.getElementById('pagination-container');
            if (!container) return;
            this.paginationListenerBound = true;
            container.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-page]');
                if (!btn || btn.disabled) return;
                e.preventDefault();
                const page = parseInt(btn.getAttribute('data-page'), 10);
                if (page > 0) {
                    this.loadImages(page);
                }
            });
        }

        clearPagination() {
            const container = document.getElementById('pagination-container');
            if (container) {
                container.innerHTML = '';
            }
        }

        renderPagination(pagination) {
            const container = document.getElementById('pagination-container');
            if (!container) return;
            const lastPage = Math.max(1, parseInt(pagination?.last_page, 10) || 1);
            if (!pagination || lastPage <= 1) {
                container.innerHTML = '';
                return;
            }
            container.innerHTML = this.generatePagination(pagination);
        }

        setupEventListeners() {
            if (this.eventListenersBound) {
                return;
            }
            this.eventListenersBound = true;

            const imageModal = document.getElementById('image-modal');
            const fileInput = document.getElementById('image-input');
            const selectBtn = document.getElementById('select-image-btn');
            const searchInput = document.getElementById('image-search');
            const clearSearchBtn = document.getElementById('clear-search');
            const sortFilter = document.getElementById('sort-filter');
            const perPageFilter = document.getElementById('per-page-filter');
            const selectAllBtn = document.getElementById('select-all-btn');
            const deselectAllBtn = document.getElementById('deselect-all-btn');
            const deleteSelectedBtn = document.getElementById('delete-selected-btn');
            const gallery = document.getElementById('image-gallery');

            if (gallery && !this.galleryClickBound) {
                this.galleryClickBound = true;
                gallery.addEventListener('click', (e) => {
                    const toggleBtn = e.target.closest('[data-action="toggle-selection"]');
                    if (toggleBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                        const item = toggleBtn.closest('.image-item');
                        if (item) {
                            this.toggleSelection(item.getAttribute('data-id'));
                        }
                        return;
                    }

                    const previewBtn = e.target.closest('[data-action="preview"]');
                    if (previewBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                        const item = previewBtn.closest('.image-item');
                        if (item) {
                            this.previewImage(item.getAttribute('data-id'));
                        }
                        return;
                    }

                    const deleteBtn = e.target.closest('[data-action="delete-image"]');
                    if (deleteBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                        const item = deleteBtn.closest('.image-item');
                        if (item) {
                            this.deleteImage(item.getAttribute('data-id'));
                        }
                        return;
                    }

                    if (e.target.closest('.overlay-actions')) {
                        return;
                    }

                    const item = e.target.closest('.image-item');
                    if (item) {
                        this.toggleSelection(item.getAttribute('data-id'));
                    }
                });
            }

            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', () => {
                    clearTimeout(searchTimeout);
                    this.searchQuery = searchInput.value;
                    searchTimeout = setTimeout(() => {
                        this.currentPage = 1;
                        this.loadImages(1);
                    }, 500);
                });
            }

            if (clearSearchBtn) {
                clearSearchBtn.addEventListener('click', () => {
                    if (searchInput) {
                        searchInput.value = '';
                    }
                    this.searchQuery = '';
                    this.currentPage = 1;
                    this.loadImages(1);
                });
            }

            if (sortFilter) {
                sortFilter.addEventListener('change', (e) => {
                    this.sortBy = e.target.value;
                    this.currentPage = 1;
                    this.loadImages(1);
                });
            }

            if (perPageFilter) {
                perPageFilter.addEventListener('change', (e) => {
                    this.perPage = parseInt(e.target.value, 10);
                    this.currentPage = 1;
                    this.loadImages(1);
                });
            }

            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', () => {
                    this.selectAllImages();
                });
            }

            if (deselectAllBtn) {
                deselectAllBtn.addEventListener('click', () => {
                    this.deselectAllImages();
                });
            }

            if (deleteSelectedBtn) {
                deleteSelectedBtn.addEventListener('click', () => {
                    this.deleteSelectedImages();
                });
            }

            // Modal events
            if (imageModal) {
                const modalShownHandler = () => {
                    this.currentPage = 1;
                    this.searchQuery = '';
                    if (searchInput) {
                        searchInput.value = '';
                    }
                    this.selectedImages.clear();
                    this.loadImages(1);
                    this.updateUI();
                };

                const modalHiddenHandler = () => {
                    console.log('Modal closed - cleaning up');
                    this.cleanupBackdrops();
                    this.resetState();
                    
                    // Comprehensive cleanup for Bootstrap modal issues
                    setTimeout(() => {
                        // Remove all modal-related styles and classes
                        document.body.style.overflow = '';
                        document.body.style.paddingRight = '';
                        document.body.classList.remove('modal-open');
                        
                        // Remove all modal backdrops
                        const backdrops = document.querySelectorAll('.modal-backdrop');
                        backdrops.forEach(backdrop => {
                            if (backdrop.parentNode) {
                                backdrop.parentNode.removeChild(backdrop);
                            }
                        });
                        
                        // Force scroll restoration
                        document.documentElement.style.overflow = '';
                        document.documentElement.style.paddingRight = '';
                        
                        console.log('Modal cleanup completed');
                    }, 100);
                };

                imageModal.addEventListener('shown.bs.modal', modalShownHandler);
                imageModal.addEventListener('hidden.bs.modal', modalHiddenHandler);

                this.eventListeners.push({
                    element: imageModal,
                    event: 'shown.bs.modal',
                    handler: modalShownHandler
                }, {
                    element: imageModal,
                    event: 'hidden.bs.modal',
                    handler: modalHiddenHandler
                });
            }

            // File upload
            if (fileInput) {
                const fileChangeHandler = (e) => {
                    const files = Array.from(e.target.files);
                    if (files.length > 0) {
                        this.uploadImages(files);
                        setTimeout(() => {
                            e.target.value = '';
                        }, 100);
                    }
                };

                fileInput.addEventListener('change', fileChangeHandler);
                this.eventListeners.push({
                    element: fileInput,
                    event: 'change',
                    handler: fileChangeHandler
                });
            }

            // Select button
            if (selectBtn) {
                const selectHandler = async () => {
                    if (this.selectedImages.size > 0) {
                        const proceed = await this.handleImageSelection();
                        if (proceed === false) {
                            return;
                        }

                        this.selectedImages.clear();
                        this.syncSelectionVisuals();

                        const modal = bootstrap.Modal.getInstance(imageModal);
                        if (modal) {
                            modal.hide();
                        } else if (typeof jQuery !== 'undefined') {
                            jQuery(imageModal).modal('hide');
                        }

                        setTimeout(() => {
                            this.cleanupBackdrops();
                            document.body.style.overflow = '';
                            document.body.style.paddingRight = '';
                            document.body.classList.remove('modal-open');
                        }, 200);
                    }
                };

                selectBtn.addEventListener('click', selectHandler);
            }
        }

        setupDragAndDrop() {
            const uploadArea = document.getElementById('upload-area');
            if (!uploadArea) return;

            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                uploadArea.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });

            ['dragenter', 'dragover'].forEach(eventName => {
                uploadArea.addEventListener(eventName, () => {
                    uploadArea.classList.add('drag-over');
                });
            });

            ['dragleave', 'drop'].forEach(eventName => {
                uploadArea.addEventListener(eventName, () => {
                    uploadArea.classList.remove('drag-over');
                });
            });

            uploadArea.addEventListener('drop', (e) => {
                const files = Array.from(e.dataTransfer.files).filter(file => file.type.startsWith(
                    'image/'));
                if (files.length > 0) {
                    this.uploadImages(files);
                }
            });
        }

        async loadImages(page = 1) {
            if (this.isLoading) {
                console.log('Already loading, skipping...');
                return;
            }

            this.isLoading = true;
            console.log('Loading images for page:', page);

            const gallery = document.getElementById('image-gallery');
            if (!gallery) return;

            this.clearPagination();

            // Show loading spinner
            gallery.innerHTML = `
                <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Yükleniyor...</span>
                </div>
                    <p class="mt-3 text-muted">Resimler yükleniyor...</p>
            </div>
        `;

            try {
                const url = new URL('/admin/media/list', window.location.origin);
                console.log(url);
                url.searchParams.set('page', page);
                url.searchParams.set('limit', this.perPage);
                url.searchParams.set('sort', this.sortBy);
                if (this.searchQuery.trim()) {
                    url.searchParams.set('search', this.searchQuery.trim());
                }

                const response = await fetch(url);
                console.log('Response status:', response.status);

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                console.log('Response data:', data);

                if (data.success && data.media && data.media.length > 0) {
                    console.log('Displaying images for page:', data.pagination.current_page);
                    this.displayImages(data.media, data.pagination);
                    this.currentPage = parseInt(data.pagination.current_page);
                    this.totalImages = data.pagination.total || 0;
                    this.updateStats();
                } else {
                    console.log('No media found for page:', page);
                    this.displayNoImages();
                    this.totalImages = 0;
                    this.updateStats();
                }
            } catch (error) {
                console.error('Error loading images:', error);
                this.displayError(error);
                this.totalImages = 0;
                this.updateStats();
            } finally {
                this.isLoading = false;
                this.updateUI();
            }
        }

        displayImages(mediaList, pagination) {
            const gallery = document.getElementById('image-gallery');
            if (!gallery) return;

            if (mediaList.length === 0) {
                this.displayNoImages();
                return;
            }

            // Gallery info güncelle
            const galleryInfo = document.getElementById('gallery-info');
            if (galleryInfo) {
                const total = pagination.total || mediaList.length;
                const current = pagination.current_page || 1;
                const perPage = pagination.per_page || this.perPage;
                galleryInfo.textContent = `${total} resim (Sayfa ${current}/${Math.ceil(total/perPage)})`;
            }

            let html = '<div class="row g-3">';

            mediaList.forEach(media => {
                const imageUrl = media.image_url || '/storage/' + media.image;
                const imageTitle = media.title || 'Resim';
                const imageAlt = media.alttext || media.title || 'Resim';
                const isSelected = this.isImageSelected(media.id);
                const escAttr = (value) => String(value ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

                html += `
                    <div class="col-md-4 col-lg-3">
                        <div class="image-item ${isSelected ? 'selected' : ''}" 
                             data-id="${media.id}" 
                             data-url="${escAttr(imageUrl)}" 
                             data-alt="${escAttr(imageAlt)}" 
                             data-title="${escAttr(imageTitle)}" 
                             data-caption="${escAttr(media.caption || '')}" 
                             data-description="${escAttr(media.description || '')}">
                            <div class="image-wrapper">
                                <img class="image-preview" 
                             src="${imageUrl}" 
                             alt="${imageAlt}"
                             title="${imageTitle}"
                                     loading="lazy"
                             onerror="this.src='/storage/uploads/2024/12/placeholder.jpg'">
                        <div class="image-overlay">
                                    <div class="overlay-content">
                                        <div class="image-title">${imageTitle}</div>
                                        ${media.caption ? `<div class="image-caption">${media.caption}</div>` : ''}
                                    </div>
                                    <div class="overlay-actions">
                                        <button type="button" class="btn btn-sm btn-light" data-action="preview" title="Önizle">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-light" data-action="toggle-selection" title="${isSelected ? 'Seçimi Kaldır' : 'Seç'}">
                                            <i class="fas ${isSelected ? 'fa-check-square' : 'fa-square'} selection-toggle-icon"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" data-action="delete-image" title="Sil">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                        </div>
                    </div>
                </div>
            `;
            });

            html += '</div>';

            gallery.innerHTML = html;
            this.renderPagination(pagination);
            this.syncSelectionVisuals();
        }

        generatePagination(pagination) {
            const currentPage = Math.max(1, parseInt(pagination.current_page, 10) || 1);
            const lastPage = Math.max(1, parseInt(pagination.last_page, 10) || 1);
            const perPage = parseInt(pagination.per_page, 10) || this.perPage;
            const total = parseInt(pagination.total, 10) || 0;
            const from = total > 0 ? ((currentPage - 1) * perPage) + 1 : 0;
            const to = total > 0 ? Math.min(currentPage * perPage, total) : 0;

            let html = `
                <nav aria-label="Image gallery pagination">
                    <ul class="pagination justify-content-center mb-0">
            `;

            // Previous button
            html += `
                <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
                    <button type="button" class="page-link" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''} aria-label="Önceki sayfa">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                </li>
            `;

            // Page numbers
            const startPage = Math.max(1, currentPage - 2);
            const endPage = Math.min(lastPage, currentPage + 2);

            if (startPage > 1) {
                html += `
                    <li class="page-item">
                        <button type="button" class="page-link" data-page="1">1</button>
                    </li>
                `;
                if (startPage > 2) {
                    html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
                }
            }

            for (let i = startPage; i <= endPage; i++) {
                html += `
                    <li class="page-item ${i === currentPage ? 'active' : ''}">
                        <button type="button" class="page-link" data-page="${i}" ${i === currentPage ? 'aria-current="page"' : ''}>${i}</button>
                    </li>
                `;
            }

            if (endPage < lastPage) {
                if (endPage < lastPage - 1) {
                    html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
                }
                html += `
                    <li class="page-item">
                        <button type="button" class="page-link" data-page="${lastPage}">${lastPage}</button>
                    </li>
                `;
            }

            // Next button
            html += `
                <li class="page-item ${currentPage >= lastPage ? 'disabled' : ''}">
                    <button type="button" class="page-link" data-page="${currentPage + 1}" ${currentPage >= lastPage ? 'disabled' : ''} aria-label="Sonraki sayfa">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </li>
            `;

            html += `
                    </ul>
                </nav>
                <div class="text-center mt-2">
                    <small class="text-muted">
                        ${total} resimden ${from}-${to} arası gösteriliyor (Sayfa ${currentPage}/${lastPage})
                    </small>
                </div>
            `;

            return html;
        }

        toggleSelection(imageId) {
            const id = this.normalizeImageId(imageId);
            if (!id) {
                return;
            }

            if (this.selectedImages.has(id)) {
                this.selectedImages.delete(id);
            } else {
                if (!this.allowsMultiSelection()) {
                    this.selectedImages.clear();
                }
                this.selectedImages.add(id);
            }

            this.syncSelectionVisuals();
            this.updateUI();
        }

        selectAllImages() {
            const imageItems = document.querySelectorAll('#image-gallery .image-item');
            imageItems.forEach(item => {
                const imageId = this.normalizeImageId(item.getAttribute('data-id'));
                if (imageId) {
                    this.selectedImages.add(imageId);
                }
            });
            this.syncSelectionVisuals();
            this.updateUI();
        }

        deselectAllImages() {
            this.selectedImages.clear();
            this.syncSelectionVisuals();
            this.updateUI();
        }

        syncSelectionVisuals() {
            const imageItems = document.querySelectorAll('#image-gallery .image-item');
            imageItems.forEach(item => {
                const imageId = this.normalizeImageId(item.getAttribute('data-id'));
                const isSelected = imageId !== null && this.selectedImages.has(imageId);
                item.classList.toggle('selected', isSelected);

                const toggleBtn = item.querySelector('[data-action="toggle-selection"]');
                if (toggleBtn) {
                    toggleBtn.title = isSelected ? 'Seçimi Kaldır' : 'Seç';
                }

                const checkIcon = item.querySelector('.selection-toggle-icon');
                if (checkIcon) {
                    checkIcon.className = isSelected
                        ? 'fas fa-check-square selection-toggle-icon'
                        : 'fas fa-square selection-toggle-icon';
                }
            });
        }

        async deleteSelectedImages() {
            if (this.selectedImages.size === 0) {
                this.showErrorMessage('Lütfen silinecek resimleri seçin');
                return;
            }
            if (!confirm(`${this.selectedImages.size} resmi silmek istediğinizden emin misiniz?`)) {
                return;
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (!csrfToken) {
                    this.showErrorMessage('CSRF token bulunamadı');
                    return;
                }

                const response = await fetch('/admin/media/delete-multiple', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        ids: Array.from(this.selectedImages).map((id) => parseInt(id, 10)).filter((n) => !Number.isNaN(n))
                    })
                });

                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    console.error('Response is not JSON:', await response.text());
                    this.showErrorMessage('Sunucu yanıtı geçersiz');
                    return;
                }

                const data = await response.json();

                if (response.ok && data.success) {
                    this.selectedImages.clear();
                    await this.loadImages(this.currentPage);
                    this.showSuccessMessage(data.message);
                } else {
                    this.showErrorMessage(data.message || 'Toplu silme işlemi başarısız');
                }
            } catch (error) {
                console.error('Toplu silme hatası:', error);
                this.showErrorMessage('Toplu silme işlemi sırasında hata oluştu: ' + error.message);
            }
        }

        // deleteImage fonksiyonunu sessiz mod ile güncelle
        async deleteImage(imageId, silent = false) {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (!csrfToken) {
                    this.showErrorMessage('CSRF token bulunamadı');
                    return;
                }

                const response = await fetch(`/admin/media/delete/${imageId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    console.error('Response is not JSON:', await response.text());
                    if (!silent) {
                        this.showErrorMessage('Sunucu yanıtı geçersiz');
                    }
                    return;
                }

                const data = await response.json();
                if (response.ok && data.success) {
                    const normalizedId = this.normalizeImageId(imageId);
                    if (normalizedId) {
                        this.selectedImages.delete(normalizedId);
                    }
                    if (!silent) {
                        this.loadImages(this.currentPage);
                        this.showSuccessMessage('Resim başarıyla silindi!');
                    }
                } else {
                    throw new Error(data.message || 'Silme işlemi başarısız');
                }
            } catch (error) {
                if (!silent) {
                    this.showErrorMessage('Resim silinirken hata oluştu: ' + error.message);
                }
                throw error;
            }
        }



        updateStats() {
            const totalImagesElement = document.getElementById('total-images');
            const selectedCountElement = document.getElementById('selected-count');

            if (totalImagesElement) {
                totalImagesElement.textContent = this.totalImages;
            }

            if (selectedCountElement) {
                selectedCountElement.textContent = this.selectedImages.size;
            }
        }

        findImageItemById(imageId) {
            const id = this.normalizeImageId(imageId);
            if (!id) {
                return null;
            }

            return document.querySelector(`#image-gallery .image-item[data-id="${id}"]`);
        }

        updateUI() {
            const deleteSelectedBtn = document.getElementById('delete-selected-btn');
            const selectBtn = document.getElementById('select-image-btn');
            const selectBtnLabel = document.getElementById('select-image-btn-label');
            const selectAllBtn = document.getElementById('select-all-btn');
            const footerInfo = document.getElementById('footer-info');
            const allowsMulti = this.allowsMultiSelection();

            if (selectAllBtn) {
                selectAllBtn.style.display = allowsMulti ? 'inline-block' : 'none';
            }

            if (deleteSelectedBtn) {
                deleteSelectedBtn.style.display = this.selectedImages.size > 0 ? 'inline-block' : 'none';
            }
            if (selectBtn) {
                selectBtn.disabled = this.selectedImages.size === 0;
            }
            if (selectBtnLabel) {
                if (this.selectedImages.size > 1 && allowsMulti) {
                    selectBtnLabel.textContent = `${this.selectedImages.size} Görseli Seç`;
                } else {
                    selectBtnLabel.textContent = 'Resmi Seç';
                }
            }
            if (footerInfo) {
                if (this.selectedImages.size === 0) {
                    footerInfo.textContent = allowsMulti
                        ? 'Birden fazla görsel seçebilirsiniz; ardından Seç.'
                        : 'Resim seçin';
                } else if (this.selectedImages.size === 1) {
                    footerInfo.textContent = allowsMulti
                        ? '1 resim seçildi (daha fazla ekleyebilirsiniz)'
                        : '1 resim seçildi';
                } else {
                    footerInfo.textContent = `${this.selectedImages.size} resim seçildi`;
                }
            }
            this.updateStats();
            this.updateDetailsPanel();
        }

        updateDetailsPanel() {
            const detailsPanel = document.getElementById('image-details');
            const singlePanel = document.getElementById('image-details-single');
            const multiPanel = document.getElementById('image-details-multi');
            const noSelectionPanel = document.getElementById('no-selection');

            if (!detailsPanel || !noSelectionPanel) {
                return;
            }

            if (this.selectedImages.size === 0) {
                detailsPanel.classList.add('d-none');
                singlePanel?.classList.remove('d-none');
                multiPanel?.classList.add('d-none');
                noSelectionPanel.classList.remove('d-none');
                return;
            }

            detailsPanel.classList.remove('d-none');
            noSelectionPanel.classList.add('d-none');

            if (this.selectedImages.size === 1) {
                singlePanel?.classList.remove('d-none');
                multiPanel?.classList.add('d-none');

                const selectedImageId = Array.from(this.selectedImages)[0];
                const imageItem = this.findImageItemById(selectedImageId);

                if (imageItem) {
                    this.showImageDetails({
                        url: imageItem.getAttribute('data-url'),
                        alt: imageItem.getAttribute('data-alt'),
                        title: imageItem.getAttribute('data-title'),
                        caption: imageItem.getAttribute('data-caption'),
                        description: imageItem.getAttribute('data-description'),
                    });
                }
                return;
            }

            singlePanel?.classList.add('d-none');
            multiPanel?.classList.remove('d-none');
            this.showMultipleSelectionDetails();
        }

        showImageDetails(imageData) {
            const detailImage = document.getElementById('detail-image');
            if (!detailImage) {
                return;
            }

            detailImage.src = imageData.url;
            detailImage.alt = imageData.alt;
            document.getElementById('detail-title').value = imageData.title || '';
            document.getElementById('detail-alt').value = imageData.alt || '';
            document.getElementById('detail-caption').value = imageData.caption || '';
            document.getElementById('detail-description').value = imageData.description || '';
            document.getElementById('detail-url').value = imageData.url || '';
        }

        showMultipleSelectionDetails() {
            const multiPanel = document.getElementById('image-details-multi');
            const multiGrid = document.getElementById('image-details-multi-grid');
            const multiCount = document.getElementById('multi-select-count');
            if (!multiPanel || !multiGrid) {
                return;
            }

            if (multiCount) {
                multiCount.textContent = String(this.selectedImages.size);
            }

            const selectedImagesHtml = Array.from(this.selectedImages).map((id) => {
                const imageItem = this.findImageItemById(id);
                if (!imageItem) {
                    return '';
                }

                const src = imageItem.getAttribute('data-url');
                const title = imageItem.getAttribute('data-title') || '';
                const safeTitle = title.replace(/</g, '&lt;');
                return `<div class="selected-image-thumbnail text-center">
                    <img src="${src}" alt="${safeTitle}" class="img-thumbnail" style="width:60px;height:60px;object-fit:cover;">
                    <small class="d-block text-center mt-1 text-truncate" style="max-width:72px;">${safeTitle}</small>
                </div>`;
            }).join('');

            multiGrid.innerHTML = selectedImagesHtml || '<p class="text-muted small mb-0">Seçili görseller bu sayfada görünmüyor olabilir.</p>';
        }

        displayNoImages() {
            const gallery = document.getElementById('image-gallery');
            if (!gallery) return;

            this.clearPagination();

            gallery.innerHTML = `
                <div class="text-center py-5">
                    <div class="empty-state">
                        <i class="fas fa-images fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Henüz resim yüklenmemiş</h5>
                        <p class="text-muted">İlk resminizi yüklemek için yukarıdaki yükleme alanını kullanın.</p>
                </div>
            </div>
        `;
        }

        displayError(error) {
            const gallery = document.getElementById('image-gallery');
            if (!gallery) return;

            this.clearPagination();

            let errorMessage = 'Resimler yüklenemedi.';
            let errorDetails = '';

            if (error.message) {
                errorDetails = error.message;
            } else if (error.toString) {
                errorDetails = error.toString();
            }

            gallery.innerHTML = `
                <div class="text-center py-5">
                <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                        <h5>Hata Oluştu</h5>
                        <p class="mb-3">${errorMessage}</p>
                        ${errorDetails ? `<details class="mt-3"><summary>Hata Detayları</summary><pre class="text-start mt-2 small">${errorDetails}</pre></details>` : ''}
                        <button type="button" class="btn btn-primary mt-3" id="gallery-retry-btn">
                            <i class="fas fa-redo me-2"></i>Tekrar Dene
                        </button>
                </div>
            </div>
        `;

            const retryBtn = document.getElementById('gallery-retry-btn');
            if (retryBtn) {
                retryBtn.addEventListener('click', () => this.loadImages(1));
            }
        }

        async uploadImages(files) {
            console.log('Uploading files:', files.length);

            const progressBar = document.getElementById('upload-progress');
            const progressBarInner = progressBar.querySelector('.progress-bar');
            const progressText = progressBar.querySelector('small');

            progressBar.classList.remove('d-none');
            progressBarInner.style.width = '0%';

            let uploadedCount = 0;
            const totalFiles = files.length;

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const formData = new FormData();
                formData.append('file', file);

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.querySelector('input[name="_token"]')?.value;
                    const response = await fetch('/admin/medias/create-ajax', {
                        method: 'POST',
                        body: formData,
                        headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' } : { 'Accept': 'application/json' }
                    });

                    if (!response.ok) {
                        throw new Error(`Upload failed: ${response.status}`);
                    }

                    const data = await response.json();
                    console.log('Upload response data:', data);

                    if (data.id) {
                        uploadedCount++;
                        console.log(`Upload successful: ${file.name}`);
                    } else {
                        throw new Error(data.message || 'Upload failed');
                    }

                    // Update progress
                    const progress = ((i + 1) / totalFiles) * 100;
                    progressBarInner.style.width = progress + '%';
                    progressText.textContent = `${uploadedCount}/${totalFiles} dosya yüklendi...`;

                } catch (error) {
                    console.error('Upload error:', error);
                    this.showErrorMessage(`Resim yüklenirken hata oluştu: ${error.message}`);
                }
            }

            // Hide progress and reload images
            setTimeout(() => {
                progressBar.classList.add('d-none');
                this.loadImages(1); // Reload to show new images immediately
                this.showSuccessMessage(`${uploadedCount} resim başarıyla yüklendi!`);
            }, 500);
        }

        showImageDetails(imageData) {
            document.getElementById('detail-image').src = imageData.url;
            document.getElementById('detail-image').alt = imageData.alt;
            document.getElementById('detail-title').value = imageData.title || '';
            document.getElementById('detail-alt').value = imageData.alt || '';
            document.getElementById('detail-caption').value = imageData.caption || '';
            document.getElementById('detail-description').value = imageData.description || '';
            document.getElementById('detail-url').value = imageData.url || '';
        }

        async handleImageSelection() {
            console.log('handleImageSelection called');
            console.log('Selected images:', this.selectedImages);
            
            // Get the first selected image ID
            const selectedImageId = Array.from(this.selectedImages)[0];
            if (!selectedImageId) {
                console.error('No image selected');
                return false;
            }

            const selectImageInput = document.getElementById('select-image');
            if (selectImageInput) {
                selectImageInput.value = selectedImageId;
            }

            const imageItem = this.findImageItemById(selectedImageId);
            if (!imageItem) {
                console.error('Image item not found for ID:', selectedImageId);
                return false;
            }

            const imageData = {
                url: imageItem.getAttribute('data-url'),
                alt: imageItem.getAttribute('data-alt'),
                title: imageItem.getAttribute('data-title'),
                caption: imageItem.getAttribute('data-caption'),
                description: imageItem.getAttribute('data-description')
            };

            console.log('Image data:', imageData);

            // Check if this is a block-based selection
            if (window.currentImageBlockIndex !== undefined) {
                this.handleBlockImageSelection(imageData);
            } else {
                // Handle traditional image selection (cover_image, detail_image, etc.)
                this.handleTraditionalImageSelection(selectedImageId, imageData);
            }
            return true;
        }

        handleBlockImageSelection(imageData) {
            const moduleName = window.currentModule || @json($module);
            const imageUrl = (imageData && imageData.url) ? String(imageData.url).trim() : '';
            const imageAlt = (imageData && (imageData.alt || imageData.title)) ? String(imageData.alt || imageData.title) : '';

            if (!imageUrl) {
                console.error('Seçilen görselin URL bilgisi bulunamadı:', imageData);
                return;
            }

            const applyFn = window['applyBlockImageFromMedia' + moduleName];
            if (typeof applyFn === 'function') {
                applyFn(imageUrl, imageAlt);
                return;
            }

            console.warn('applyBlockImageFromMedia' + moduleName + ' tanımlı değil, görsel input güncellenemedi.');
        }

        handleTraditionalImageSelection(selectedImageId, imageData) {
            // Get the data-type from the modal or link that opened it
            const dataType = window.currentImageDataType || 'cover_image';
            console.log('Handling traditional image selection:', { dataType, selectedImageId });

            // Set the data-type attribute on the hidden select-image-link for old system compatibility
            const selectImageLink = document.getElementById('select-image-link');
            if (selectImageLink) {
                selectImageLink.setAttribute('data-type', dataType);
            }

            const previewSyncMap = {
                cover_image: ['cover-preview', 'delete-cover-image', 'cover-preview-empty'],
                detail_image: ['detail-preview', 'delete-detail-image', 'detail-preview-empty'],
                banner_image: ['banner-preview', 'delete-banner-image', 'banner-preview-empty'],
            };

            if (dataType === 'cover_image') {
                const coverImageInput = document.getElementById('cover-image-input');
                const coverPreview = document.getElementById('cover-preview');
                const deleteCoverImage = document.getElementById('delete-cover-image');
                const coverPreviewEmpty = document.getElementById('cover-preview-empty');

                if (coverImageInput) coverImageInput.value = selectedImageId;
                if (coverPreview) {
                    coverPreview.src = imageData.url;
                    coverPreview.classList.remove('d-none');
                }
                if (coverPreviewEmpty) coverPreviewEmpty.classList.add('d-none');
                if (deleteCoverImage) deleteCoverImage.classList.remove('d-none');
            } else if (dataType === 'detail_image') {
                const detailImageInput = document.getElementById('detail-image-input');
                const detailPreview = document.getElementById('detail-preview');
                const deleteDetailImage = document.getElementById('delete-detail-image');
                const detailPreviewEmpty = document.getElementById('detail-preview-empty');

                if (detailImageInput) detailImageInput.value = selectedImageId;
                if (detailPreview) {
                    detailPreview.src = imageData.url;
                    detailPreview.classList.remove('d-none');
                }
                if (detailPreviewEmpty) detailPreviewEmpty.classList.add('d-none');
                if (deleteDetailImage) deleteDetailImage.classList.remove('d-none');
            } else if (dataType === 'banner_image') {
                const bannerImageInput = document.getElementById('banner-image-input');
                const bannerPreview = document.getElementById('banner-preview');
                const deleteBannerImage = document.getElementById('delete-banner-image');
                const bannerPreviewEmpty = document.getElementById('banner-preview-empty');

                if (bannerImageInput) bannerImageInput.value = selectedImageId;
                if (bannerPreview) {
                    bannerPreview.src = imageData.url;
                    bannerPreview.classList.remove('d-none');
                }
                if (bannerPreviewEmpty) bannerPreviewEmpty.classList.add('d-none');
                if (deleteBannerImage) deleteBannerImage.classList.remove('d-none');
            } else if (dataType === 'icon') {
                const iconInput = document.getElementById('icon-input');
                const iconPreview = document.getElementById('icon-preview');
                const deleteIcon = document.getElementById('delete-icon');

                if (iconInput) iconInput.value = selectedImageId;
                if (iconPreview) {
                    iconPreview.src = imageData.url;
                    iconPreview.classList.remove('d-none');
                }
                if (deleteIcon) deleteIcon.classList.remove('d-none');
            } else if (dataType === 'slider_image') {
                const sliderImageInput = document.getElementById('slider-image-input');
                if (sliderImageInput) sliderImageInput.value = selectedImageId;
            }

            const syncPair = previewSyncMap[dataType];
            if (syncPair && typeof window.syncYaMediaPreviewField === 'function') {
                window.syncYaMediaPreviewField(syncPair[0], syncPair[1], syncPair[2]);
            } else if (typeof window.syncYaMediaPreviewFields === 'function') {
                window.syncYaMediaPreviewFields();
            }

            const eventDetail = {
                dataId: selectedImageId,
                dataType: dataType,
                imageData: imageData,
            };

            document.dispatchEvent(new CustomEvent('imageSelected', {
                bubbles: true,
                detail: eventDetail,
            }));

            if (selectImageLink) {
                selectImageLink.dispatchEvent(new CustomEvent('imageSelected', {
                    detail: eventDetail,
                }));
            }
        }

        previewImage(imageId) {
            const imageItem = document.querySelector(`[data-id="${imageId}"]`);
            if (imageItem) {
                const imageData = {
                    url: imageItem.getAttribute('data-url'),
                    alt: imageItem.getAttribute('data-alt'),
                    title: imageItem.getAttribute('data-title'),
                    caption: imageItem.getAttribute('data-caption'),
                    description: imageItem.getAttribute('data-description')
                };

                // Show image in a lightbox or modal
                this.showImagePreview(imageData);
            }
        }

        showImagePreview(imageData) {
            // Create a lightbox modal
            const lightbox = document.createElement('div');
            lightbox.className = 'lightbox-overlay';
            lightbox.innerHTML = `
                <div class="lightbox-content">
                    <div class="lightbox-header">
                        <h5>${imageData.title}</h5>
                        <button class="btn-close" onclick="this.closest('.lightbox-overlay').remove()"></button>
                    </div>
                    <div class="lightbox-body">
                        <img src="${imageData.url}" alt="${imageData.alt}" class="img-fluid">
                        <div class="image-info mt-3">
                            <p><strong>Alt Metin:</strong> ${imageData.alt}</p>
                            <p><strong>Altyazı:</strong> ${imageData.caption || 'Yok'}</p>
                            <p><strong>Açıklama:</strong> ${imageData.description || 'Yok'}</p>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(lightbox);

            // Close on background click
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    lightbox.remove();
                }
            });
        }

        showSuccessMessage(message) {
            // Create a toast notification
            const toast = document.createElement('div');
            toast.className = 'toast show position-fixed';
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
            toast.innerHTML = `
                <div class="toast-header bg-success text-white">
                    <i class="fas fa-check me-2"></i>
                    <strong class="me-auto">Başarılı</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            `;

            document.body.appendChild(toast);
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        showErrorMessage(message) {
            // Create a toast notification
            const toast = document.createElement('div');
            toast.className = 'toast show position-fixed';
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
            toast.innerHTML = `
                <div class="toast-header bg-danger text-white">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong class="me-auto">Hata</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            `;

            document.body.appendChild(toast);
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }

        cleanupBackdrops() {
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(backdrop => {
                if (backdrop.parentNode) {
                    backdrop.parentNode.removeChild(backdrop);
                }
            });
            
            // Also clean up any Bootstrap 4/5 modal classes that might be left
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        }

        resetState() {
            this.currentPage = 1;
            this.isLoading = false;
            this.selectedImages.clear();
            this.searchQuery = '';
            this.initialized = false;
            
            // Remove overflow hidden from body when modal is closed
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        }

        removeEventListeners() {
            this.eventListeners.forEach(({
                element,
                event,
                handler
            }) => {
                if (element && element.removeEventListener) {
                    element.removeEventListener(event, handler);
                }
            });
            this.eventListeners = [];
        }
    }

    // Initialize singleton instance (window scope for inline handlers & external scripts)
    document.addEventListener('DOMContentLoaded', function() {
        // Clean up any existing modal issues on page load
        window.fixModalOverflow();
        
        window.imageModalManager = new ImageModalManager();
    });

    // Global function to open image modal
    window.openImageModal = function(blockIndex, blockType = 'image', itemIndex = null, module = 'pages') {
        // Store the current block index for image selection
        window.currentImageBlockIndex = blockIndex;
        window.currentImageBlockType = blockType;
        window.currentImageItemIndex = itemIndex;
        window.currentModule = module;

        // Clean up any existing backdrops first
        if (window.imageModalManager) {
            window.imageModalManager.cleanupBackdrops();
        }

        // Show the image modal
        const imageModal = document.getElementById('image-modal');
        if (imageModal) {
            const modal = new bootstrap.Modal(imageModal);
            modal.show();
        } else {
            console.error('Image modal not found!');
            alert('Resim modalı bulunamadı!');
        }
    };

    // Global function to open image modal for traditional image selection (cover_image, detail_image, etc.)
    window.openImageModalForType = function(dataType) {
        // Store the data type for traditional image selection
        window.currentImageDataType = dataType;
        window.currentImageBlockIndex = undefined; // Clear block index to indicate traditional selection

        // Yeni medya seçici (arama, sürükle-bırak yükleme, alt metin): kapak, banner, logo vb. tekil görseller de bununla seçilir.
        if (window.BEMedia && window.BEMedia.cfg.list && window.imageModalManager) {
            window.BEMedia.openPicker({
                kind: 'image',
                onPick: function (picked) {
                    const m = picked[0];
                    if (!m) return;
                    window.currentImageDataType = dataType;
                    window.imageModalManager.handleTraditionalImageSelection(m.id, { id: m.id, url: m.url, alt: m.alt, title: m.title, caption: m.caption });
                },
            });
            return;
        }

        // Clean up any existing backdrops first
        if (window.imageModalManager) {
            window.imageModalManager.cleanupBackdrops();
        }

        // Show the image modal
        const imageModal = document.getElementById('image-modal');
        if (imageModal) {
            const modal = new bootstrap.Modal(imageModal);
            modal.show();
        } else {
            console.error('Image modal not found!');
            alert('Resim modalı bulunamadı!');
        }
    };

    // Utility function to copy to clipboard
    window.copyToClipboard = function(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.select();
            document.execCommand('copy');

            // Show feedback
            const originalValue = element.value;
            element.value = 'Kopyalandı!';
            setTimeout(() => {
                element.value = originalValue;
            }, 1000);
        }
    };

    // Global function to fix modal overflow issues
    window.fixModalOverflow = function() {
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        document.body.classList.remove('modal-open');
        document.documentElement.style.overflow = '';
        document.documentElement.style.paddingRight = '';
        
        const backdrops = document.querySelectorAll('.modal-backdrop');
        backdrops.forEach(backdrop => {
            if (backdrop.parentNode) {
                backdrop.parentNode.removeChild(backdrop);
            }
        });
    };

    // Compatibility with old system - handle image-modal-link clicks
    document.addEventListener('DOMContentLoaded', function() {
        // Handle clicks on image-modal-link elements (old system compatibility)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('image-modal-link') || e.target.closest('.image-modal-link')) {
                const link = e.target.classList.contains('image-modal-link') ? e.target : e.target.closest('.image-modal-link');
                const dataType = link.getAttribute('data-type');
                
                if (dataType) {
                    // Use the new modal system for traditional image selection
                    window.openImageModalForType(dataType);
                }
            }
        });

        // Handle clicks on select-image-link (old system compatibility)
        document.addEventListener('click', function(e) {
            if (e.target.id === 'select-image-link' || e.target.closest('#select-image-link')) {
                const link = e.target.id === 'select-image-link' ? e.target : e.target.closest('#select-image-link');
                const dataType = link.getAttribute('data-type');
                const dataId = document.getElementById('select-image')?.value;
                
                if (dataId && dataType) {
                    // Trigger the new modal's select button
                    const selectBtn = document.getElementById('select-image-btn');
                    if (selectBtn && !selectBtn.disabled) {
                        selectBtn.click();
                    }
                }
            }
        });
    });
</script>

<style>
    /* Modern Image Modal Styles */
    .modal-xl {
        max-width: 95%;
        width: 95%;
    }

    .modal-content {
        border-radius: 12px;
        border: none;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }

    .modal-body {
        max-height: 90vh;
        overflow: scroll;
    }

    .modal-footer {
        background: #f8f9fa;
        border-top: 1px solid #dee2e6;
        padding: 1rem 1.5rem;
        border-radius: 0 0 12px 12px;
    }

    /* Upload Area Styles */
    .upload-area {
        border: 2px dashed #dee2e6;
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        background: #f8f9fa;
        cursor: pointer;
    }

    .upload-area:hover,
    .upload-area.drag-over {
        border-color: #667eea;
        background: #f0f4ff;
    }

    .upload-content {
        color: #6c757d;
    }

    /* Gallery Styles */
    .gallery-container {
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .gallery-header {
        background: white;
        border-bottom: 1px solid #dee2e6;
        flex-shrink: 0;
    }

    .gallery-content {
        flex: 1;
        overflow-y: auto;
        background: #f8f9fa;
        max-height: 60vh;
    }

    .gallery-pagination {
        background: white;
        border-top: 1px solid #dee2e6;
        flex-shrink: 0;
        position: relative;
        z-index: 2;
    }

    .gallery-pagination .page-link {
        cursor: pointer;
    }

    .gallery-pagination .page-item.disabled .page-link {
        pointer-events: none;
    }

    /* Image Item Styles */
    .image-item {
        position: relative;
        cursor: pointer;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
        background: white;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .image-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }

    .image-item.selected {
        border: 3px solid #28a745;
        box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.2);
    }

    .image-wrapper {
        position: relative;
        aspect-ratio: 1;
        overflow: hidden;
    }

    .image-preview {
        width: 100%;
        height: 100%;
        object-fit: contain;
        transition: transform 0.3s ease;
    }

    .image-item:hover .image-preview {
        transform: scale(1.05);
    }

    .image-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        opacity: 0;
        transition: opacity 0.3s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 1rem;
    }

    .image-item:hover .image-overlay {
        opacity: 1;
    }

    .overlay-content {
        text-align: center;
    }

    .image-title {
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }

    .image-caption {
        font-size: 0.8rem;
        opacity: 0.9;
    }

    .overlay-actions {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
    }

    .overlay-actions .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    /* Stats Section */
    .stat-item {
        padding: 0.75rem;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .stat-number {
        font-size: 1.25rem;
        font-weight: bold;
        color: #667eea;
    }

    .stat-label {
        color: #6c757d;
        font-size: 0.75rem;
    }

    /* Empty State */
    .empty-state {
        padding: 3rem 1rem;
    }

    /* Toast Notifications */
    .toast {
        min-width: 300px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .modal-xl {
            max-width: 100%;
            width: 100%;
            margin: 0;
        }

        .modal-body .container-fluid {
            flex-direction: column;
        }

        .col-lg-2 {
            order: 2;
        }

        .col-lg-7 {
            order: 1;
        }

        .col-lg-3 {
            order: 3;
        }
    }

    /* Loading States */
    .spinner-border {
        width: 3rem;
        height: 3rem;
    }

    /* Custom Scrollbar */
    .gallery-content::-webkit-scrollbar {
        width: 6px;
    }

    .gallery-content::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .gallery-content::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .gallery-content::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    /* Fix for right column details */
    .col-lg-3 {
        height: 100%;
    }

    .col-lg-3 .p-3 {
        height: 100%;
        overflow-y: auto;
    }

    /* Better spacing for small screens */
    @media (max-width: 1200px) {
        .col-lg-2 {
            width: 25%;
        }

        .col-lg-7 {
            width: 50%;
        }

        .col-lg-3 {
            width: 25%;
        }
    }

    /* Modal centering fixes */
    .modal-dialog-centered {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: calc(100% - 1rem);
    }

    /* Fix for modal overflow issues */
    body:not(.modal-open) {
        overflow: auto !important;
        padding-right: 0 !important;
    }

    /* Ensure page is scrollable after modal closes */
    html:not(.modal-open) {
        overflow: auto !important;
        padding-right: 0 !important;
    }

    /* Right column layout fixes */
    #no-selection {
        min-height: 300px;
    }

    #image-details {
        min-height: 300px;
    }

    /* Lightbox Styles */
    .lightbox-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .lightbox-content {
        background: white;
        border-radius: 12px;
        max-width: 90%;
        max-height: 90%;
        overflow: auto;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }

    .lightbox-header {
        padding: 1rem;
        border-bottom: 1px solid #dee2e6;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .lightbox-body {
        padding: 1rem;
    }

    .lightbox-body img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
    }

    .image-info {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 8px;
        margin-top: 1rem;
    }

    /* Selected images grid */
    .selected-images-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
        gap: 0.5rem;
        max-height: 300px;
        overflow-y: auto;
    }

    .selected-image-thumbnail {
        text-align: center;
        padding: 0.25rem;
        border-radius: 6px;
        background: #f8f9fa;
        transition: all 0.2s ease;
    }

    .selected-image-thumbnail:hover {
        background: #e9ecef;
        transform: scale(1.05);
    }

    .selected-image-thumbnail img {
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .selected-image-thumbnail small {
        font-size: 0.7rem;
        color: #6c757d;
        word-break: break-word;
        line-height: 1.2;
    }
</style>
@endonce