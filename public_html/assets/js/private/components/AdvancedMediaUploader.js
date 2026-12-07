/**
 * Advanced Multi-Media Upload System for Documentation
 * Supports up to 8 photos/videos with Swiper preview
 * Features: Drag & drop, file validation, preview gallery
 */

export class AdvancedMediaUploader {
    constructor(manager) {
        this.manager = manager;
        this.uploadedFiles = [];
        this.maxFiles = 8;
        this.swiperInstance = null;
        this.acceptedTypes = {
            images: ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'],
            videos: ['video/mp4', 'video/webm', 'video/ogg', 'video/avi', 'video/mov']
        };
        this.maxSizes = {
            image: 5 * 1024 * 1024, // 5MB
            video: 50 * 1024 * 1024 // 50MB
        };
    }

    /**
     * Show advanced upload modal with Swiper
     */
    async showUploadModal(existingFiles = []) {
        this.uploadedFiles = [...existingFiles];

        const { value: formValues } = await Swal.fire({
            title: '📁 Upload Media Dokumentasi',
            html: this.#getUploadModalTemplate(),
            width: '90%',
            maxWidth: '1000px',
            showCancelButton: true,
            confirmButtonText: '✅ Selesai Upload',
            cancelButtonText: '❌ Batal',
            confirmButtonColor: '#059669',
            cancelButtonColor: '#6b7280',
            didOpen: () => {
                this.#initializeUploadModal();
            },
            willClose: () => {
                this.#cleanupUploadModal();
            },
            preConfirm: () => {
                return this.#validateAndGetFormData();
            },
            customClass: {
                popup: 'swal-upload-popup'
            }
        });

        if (formValues) {
            return {
                files: this.uploadedFiles,
                metadata: formValues
            };
        }

        return null;
    }

    /**
     * Get upload modal template
     * @private
     */
    #getUploadModalTemplate() {
        return `
            <div class="space-y-6">
                <!-- Upload Area -->
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-400 transition-colors"
                     id="uploadDropZone">
                    <div class="space-y-4">
                        <div class="mx-auto w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-cloud-upload-alt text-2xl text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-lg font-medium text-gray-900 mb-2">
                                Drop files here or click to browse
                            </p>
                            <p class="text-sm text-gray-500 mb-4">
                                Upload up to ${this.maxFiles} photos/videos<br>
                                <strong>Photos:</strong> JPG, PNG, GIF, WebP (max 5MB)<br>
                                <strong>Videos:</strong> MP4, WebM, MOV (max 50MB)
                            </p>
                            <button type="button" id="browseFilesBtn"
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors">
                                <i class="fas fa-folder-open mr-2"></i>Browse Files
                            </button>
                        </div>
                    </div>
                </div>

                <!-- File Input (Hidden) -->
                <input type="file" id="fileInput" multiple accept="image/*,video/*" class="hidden">

                <!-- Upload Progress -->
                <div id="uploadProgress" class="hidden">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-blue-800">Uploading files...</span>
                            <span id="progressText" class="text-sm text-blue-600">0%</span>
                        </div>
                        <div class="w-full bg-blue-200 rounded-full h-2">
                            <div id="progressBar" class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <!-- Preview Gallery with Swiper -->
                <div id="mediaPreviewContainer" class="hidden">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-medium text-gray-900">
                                <i class="fas fa-images mr-2"></i>Media Preview
                            </h4>
                            <span id="fileCount" class="text-sm text-gray-500">0 / ${this.maxFiles} files</span>
                        </div>

                        <!-- Swiper Container -->
                        <div class="swiper mediaSwiper">
                            <div class="swiper-wrapper" id="swiperWrapper">
                                <!-- Slides will be added dynamically -->
                            </div>
                            <div class="swiper-pagination"></div>
                            <div class="swiper-button-next"></div>
                            <div class="swiper-button-prev"></div>
                        </div>
                    </div>
                </div>

                <!-- Metadata Form -->
                <div class="space-y-4">
                    <h4 class="font-medium text-gray-900 border-b pb-2">
                        <i class="fas fa-info-circle mr-2"></i>Informasi Dokumentasi
                    </h4>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Judul Dokumentasi *
                            </label>
                            <input type="text" id="docTitle" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan judul dokumentasi">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Kategori *
                            </label>
                            <select id="docCategory" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih Kategori</option>
                                <option value="Bantuan Pendidikan">Bantuan Pendidikan</option>
                                <option value="Bantuan Kesehatan">Bantuan Kesehatan</option>
                                <option value="Program Ramadhan">Program Ramadhan</option>
                                <option value="Wakaf Produktif">Wakaf Produktif</option>
                                <option value="Bantuan Palestina">Bantuan Palestina</option>
                                <option value="Donasi Bencana Alam">Donasi Bencana Alam</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Lokasi *
                            </label>
                            <input type="text" id="docLocation" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Lokasi kegiatan">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tanggal Kegiatan *
                            </label>
                            <input type="date" id="docDate" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Jumlah Penerima Manfaat
                            </label>
                            <input type="number" id="docBeneficiaries" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="0">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Status
                            </label>
                            <select id="docStatus"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Deskripsi
                        </label>
                        <textarea id="docDescription" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Deskripsi kegiatan dokumentasi..."></textarea>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" id="docFeatured"
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <label for="docFeatured" class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-star text-yellow-500 mr-1"></i>Jadikan dokumentasi unggulan
                        </label>
                    </div>
                </div>
            </div>

            <style>
                .mediaSwiper {
                    width: 100%;
                    height: 200px;
                    margin: 20px 0;
                }

                .swiper-slide {
                    text-align: center;
                    font-size: 18px;
                    background: #fff;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    border-radius: 8px;
                    overflow: hidden;
                    position: relative;
                }

                .swiper-slide img,
                .swiper-slide video {
                    display: block;
                    width: 100%;
                    height: 100%;
                    object-fit: cover;
                }

                .media-remove-btn {
                    position: absolute;
                    top: 8px;
                    right: 8px;
                    background: rgba(239, 68, 68, 0.9);
                    color: white;
                    border: none;
                    border-radius: 50%;
                    width: 24px;
                    height: 24px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    z-index: 10;
                    transition: background-color 0.2s;
                }

                .media-remove-btn:hover {
                    background: rgba(220, 38, 38, 0.9);
                }

                .media-info {
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    background: linear-gradient(transparent, rgba(0,0,0,0.7));
                    color: white;
                    padding: 8px;
                    font-size: 12px;
                    z-index: 5;
                }

                .swal-upload-popup {
                    font-family: inherit;
                }
            </style>
        `;
    }

    /**
     * Initialize upload modal functionality
     * @private
     */
    #initializeUploadModal() {
        const dropZone = document.getElementById('uploadDropZone');
        const fileInput = document.getElementById('fileInput');
        const browseBtn = document.getElementById('browseFilesBtn');

        // File input change
        fileInput.addEventListener('change', (e) => {
            this.#handleFileSelection(e.target.files);
        });

        // Browse button click
        browseBtn.addEventListener('click', () => {
            fileInput.click();
        });

        // Drag and drop
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-blue-400', 'bg-blue-50');
        });

        dropZone.addEventListener('dragleave', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-blue-400', 'bg-blue-50');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-blue-400', 'bg-blue-50');
            this.#handleFileSelection(e.dataTransfer.files);
        });

        dropZone.addEventListener('click', () => {
            fileInput.click();
        });

        // Initialize with existing files if any
        if (this.uploadedFiles.length > 0) {
            this.#updatePreviewGallery();
        }
    }

    /**
     * Handle file selection
     * @private
     */
    async #handleFileSelection(files) {
        const fileArray = Array.from(files);

        // Check total file limit
        if (this.uploadedFiles.length + fileArray.length > this.maxFiles) {
            Swal.showValidationMessage(`Maximum ${this.maxFiles} files allowed`);
            return;
        }

        // Process files
        for (const file of fileArray) {
            const validation = this.#validateFile(file);
            if (!validation.valid) {
                Swal.showValidationMessage(validation.error);
                return;
            }

            // Create file object
            const fileObj = await this.#createFileObject(file);
            this.uploadedFiles.push(fileObj);
        }

        this.#updatePreviewGallery();
    }

    /**
     * Validate file
     * @private
     */
    #validateFile(file) {
        const isImage = this.acceptedTypes.images.includes(file.type);
        const isVideo = this.acceptedTypes.videos.includes(file.type);

        if (!isImage && !isVideo) {
            return {
                valid: false,
                error: `File type ${file.type} is not supported`
            };
        }

        const maxSize = isImage ? this.maxSizes.image : this.maxSizes.video;
        if (file.size > maxSize) {
            const maxSizeMB = maxSize / (1024 * 1024);
            return {
                valid: false,
                error: `File size exceeds ${maxSizeMB}MB limit`
            };
        }

        return { valid: true };
    }

    /**
     * Create file object with preview
     * @private
     */
    async #createFileObject(file) {
        return new Promise((resolve) => {
            const reader = new FileReader();

            reader.onload = (e) => {
                const fileObj = {
                    id: Date.now() + Math.random(),
                    file: file,
                    name: file.name,
                    size: file.size,
                    type: file.type.startsWith('image/') ? 'photo' : 'video',
                    preview: e.target.result,
                    caption: ''
                };

                resolve(fileObj);
            };

            reader.readAsDataURL(file);
        });
    }

    /**
     * Update preview gallery with Swiper
     * @private
     */
    #updatePreviewGallery() {
        const container = document.getElementById('mediaPreviewContainer');
        const fileCount = document.getElementById('fileCount');
        const wrapper = document.getElementById('swiperWrapper');

        if (this.uploadedFiles.length === 0) {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        fileCount.textContent = `${this.uploadedFiles.length} / ${this.maxFiles} files`;

        // Update swiper slides
        wrapper.innerHTML = this.uploadedFiles.map((fileObj, index) => {
            const isImage = fileObj.type === 'photo';
            const mediaElement = isImage
                ? `<img src="${fileObj.preview}" alt="${fileObj.name}">`
                : `<video src="${fileObj.preview}" muted preload="metadata"></video>`;

            return `
                <div class="swiper-slide">
                    ${mediaElement}
                    <button class="media-remove-btn" onclick="window.removeMediaFile(${index})" title="Remove">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                    <div class="media-info">
                        <div class="font-medium">${fileObj.name}</div>
                        <div class="text-xs opacity-75">
                            ${isImage ? 'Image' : 'Video'} • ${this.#formatFileSize(fileObj.size)}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        // Initialize/update Swiper
        this.#initializeSwiper();

        // Make remove function global
        window.removeMediaFile = (index) => this.#removeFile(index);
    }

    /**
     * Initialize Swiper
     * @private
     */
    #initializeSwiper() {
        if (this.swiperInstance) {
            this.swiperInstance.destroy(true, true);
        }

        this.swiperInstance = new Swiper('.mediaSwiper', {
            slidesPerView: 1,
            spaceBetween: 10,
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 20,
                },
                768: {
                    slidesPerView: 3,
                    spaceBetween: 30,
                },
            },
        });
    }

    /**
     * Remove file
     * @private
     */
    #removeFile(index) {
        this.uploadedFiles.splice(index, 1);
        this.#updatePreviewGallery();
    }

    /**
     * Format file size
     * @private
     */
    #formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Validate and get form data
     * @private
     */
    #validateAndGetFormData() {
        const title = document.getElementById('docTitle').value.trim();
        const category = document.getElementById('docCategory').value;
        const location = document.getElementById('docLocation').value.trim();
        const eventDate = document.getElementById('docDate').value;

        if (!title) {
            Swal.showValidationMessage('Judul dokumentasi harus diisi');
            return false;
        }

        if (!category) {
            Swal.showValidationMessage('Kategori harus dipilih');
            return false;
        }

        if (!location) {
            Swal.showValidationMessage('Lokasi harus diisi');
            return false;
        }

        if (!eventDate) {
            Swal.showValidationMessage('Tanggal kegiatan harus diisi');
            return false;
        }

        if (this.uploadedFiles.length === 0) {
            Swal.showValidationMessage('Minimal satu file media harus diupload');
            return false;
        }

        return {
            title: title,
            category: category,
            location: location,
            eventDate: eventDate,
            description: document.getElementById('docDescription').value.trim(),
            beneficiaries: parseInt(document.getElementById('docBeneficiaries').value) || 0,
            status: document.getElementById('docStatus').value,
            isFeatured: document.getElementById('docFeatured').checked
        };
    }

    /**
     * Cleanup upload modal
     * @private
     */
    #cleanupUploadModal() {
        if (this.swiperInstance) {
            this.swiperInstance.destroy(true, true);
            this.swiperInstance = null;
        }

        // Clean up global function
        if (window.removeMediaFile) {
            delete window.removeMediaFile;
        }
    }
}
