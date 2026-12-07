/**
 * Program Upload Handler - Simple Modal Version
 * Handles file upload functionality with simple modal preview overlay
 * Clean solution that avoids SweetAlert modal conflicts
 */

console.log('🔧 UPLOAD HANDLER: Simple modal version - clean and working');

let uploadState = {
    selectedFile: null,
    isProcessing: false,
    previewUrl: null
};

// Main setup function - called by ProgramManager
function setupModalUpload() {
    console.log('🔧 UPLOAD HANDLER: Setting up modal upload...');

    // Wait for SweetAlert modal to be ready
    const checkModalElements = () => {
        const elements = {
            fileInput: document.getElementById('imageInput'),
            uploadArea: document.getElementById('uploadArea'),
            imagePreview: document.getElementById('imagePreview'),
            previewImg: document.getElementById('previewImg'),
            removePreview: document.getElementById('removePreview'),
            fileInfo: document.getElementById('fileInfo'),
            fileName: document.getElementById('fileName'),
            fileSize: document.getElementById('fileSize')
        };

        console.log('🔧 UPLOAD HANDLER: Modal elements check:', {
            fileInput: !!elements.fileInput,
            uploadArea: !!elements.uploadArea,
            imagePreview: !!elements.imagePreview,
            previewImg: !!elements.previewImg,
            removePreview: !!elements.removePreview,
            fileInfo: !!elements.fileInfo,
            fileName: !!elements.fileName,
            fileSize: !!elements.fileSize
        });

        // Additional debug - check if elements exist in DOM
        console.log('🔍 DOM DEBUG:', {
            removePreviewElement: document.getElementById('removePreview'),
            removePreviewExists: !!document.getElementById('removePreview'),
            allButtons: document.querySelectorAll('button').length,
            allElementsWithId: document.querySelectorAll('[id]').length
        });

        return elements;
    };

    const elements = checkModalElements();

    if (!elements.fileInput || !elements.uploadArea) {
        console.log('❌ UPLOAD HANDLER: Required elements not found');
        return false;
    }

    console.log('✅ UPLOAD HANDLER: Modal elements found, attaching handlers');

    // File input change handler
    elements.fileInput.addEventListener('change', function(e) {
        console.log('📂 UPLOAD HANDLER: File input changed');
        handleFileSelection(e.target.files, elements);
    });

    // Remove preview button handler
    if (elements.removePreview) {
        elements.removePreview.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('🗑️ UPLOAD HANDLER: Remove preview button clicked');
            clearImagePreview(elements);
        });
        console.log('✅ UPLOAD HANDLER: Remove preview handler attached');
    } else {
        console.log('⚠️ UPLOAD HANDLER: Remove preview button not found');
    }

    console.log('✅ UPLOAD HANDLER: Modal upload handlers attached successfully');
    return true;
}

// Handle file selection
function handleFileSelection(files, elements) {
    if (!files || files.length === 0) {
        console.log('❌ UPLOAD HANDLER: No files selected');
        return;
    }

    const file = files[0];
    console.log('📁 UPLOAD HANDLER: Processing file:', {
        name: file.name,
        size: file.size,
        type: file.type
    });

    // Validate file
    const validation = validateFile(file);
    if (!validation.valid) {
        console.log('❌ UPLOAD HANDLER: File validation failed:', validation.error);
        alert('Error: ' + validation.error);
        clearFileInput(elements);
        return;
    }

    // Process file
    processFile(file, elements);
}

// Validate file
function validateFile(file) {
    // Check file type
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!allowedTypes.includes(file.type)) {
        return {
            valid: false,
            error: 'Tipe file tidak valid. Gunakan JPG atau PNG.'
        };
    }

    // Check file size (5MB max)
    const maxSize = 5 * 1024 * 1024;
    if (file.size > maxSize) {
        return {
            valid: false,
            error: 'Ukuran file terlalu besar. Maksimal 5MB.'
        };
    }

    return { valid: true };
}

// Process and preview file
function processFile(file, elements) {
    console.log('📤 UPLOAD HANDLER: Processing file for preview');

    uploadState.isProcessing = true;
    uploadState.selectedFile = file;

    // Create FileReader
    const reader = new FileReader();

    reader.onload = function(e) {
        console.log('✅ UPLOAD HANDLER: File read successfully');

        const result = e.target.result;
        uploadState.previewUrl = result;

        // Update preview - show simple modal overlay
        showSimpleModalPreview(result, file, elements);

        // Update ProgramManager
        if (window.programManager) {
            // Keep data URL for preview if needed
            window.programManager.selectedImage = result;
            // Store actual File object for upload
            window.programManager.selectedImageFile = file;
            // When choosing a new file, we don't need explicit remove flag
            window.programManager.imageRemoved = 0;
            console.log('✅ UPLOAD HANDLER: ProgramManager updated');
        }

        uploadState.isProcessing = false;
        console.log('✅ UPLOAD HANDLER: File processing completed');
    };

    reader.onerror = function() {
        console.error('❌ UPLOAD HANDLER: File read error');
        alert('Error membaca file. Silakan coba lagi.');
        clearFileInput(elements);
        uploadState.isProcessing = false;
    };

    reader.readAsDataURL(file);
}

// Show simple modal preview overlay
function showSimpleModalPreview(imageSrc, file, elements) {
    console.log('🖼️ SIMPLE MODAL: Creating preview overlay...');

    // Remove any existing preview
    const existingPreview = document.getElementById('simple-modal-preview');
    if (existingPreview) {
        existingPreview.remove();
    }

    const modalPreview = document.createElement('div');
    modalPreview.id = 'simple-modal-preview';
    modalPreview.innerHTML = `
        <div style="
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: rgba(0, 0, 0, 0.75) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            z-index: 99999 !important;
        ">
            <div style="
                background: white !important;
                border-radius: 12px !important;
                padding: 30px !important;
                max-width: 500px !important;
                width: 90% !important;
                max-height: 80vh !important;
                overflow-y: auto !important;
                text-align: center !important;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3) !important;
            ">
                <h3 style="
                    margin: 0 0 20px 0 !important;
                    color: #059669 !important;
                    font-size: 20px !important;
                    font-weight: 600 !important;
                ">🖼️ Preview Gambar</h3>

                <img src="${imageSrc}" alt="Preview: ${file.name}" style="
                    display: block !important;
                    max-width: 100% !important;
                    width: auto !important;
                    height: auto !important;
                    max-height: 300px !important;
                    border: 2px solid #059669 !important;
                    border-radius: 8px !important;
                    object-fit: contain !important;
                    margin: 0 auto 20px auto !important;
                    background: #f9f9f9 !important;
                    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1) !important;
                " />

                <div style="
                    background: #f0fdf4 !important;
                    border: 1px solid #10b981 !important;
                    border-radius: 8px !important;
                    padding: 15px !important;
                    margin: 20px 0 !important;
                    text-align: left !important;
                ">
                    <div style="
                        margin-bottom: 8px !important;
                        font-size: 14px !important;
                        color: #059669 !important;
                    "><strong>📁 Nama File:</strong> ${file.name}</div>
                    <div style="
                        font-size: 14px !important;
                        color: #059669 !important;
                    "><strong>📏 Ukuran File:</strong> ${formatFileSize(file.size)}</div>
                </div>

                <div style="margin-top: 25px !important;">
                    <button onclick="window.confirmPreview()" style="
                        display: inline-block !important;
                        margin-right: 10px !important;
                        padding: 12px 24px !important;
                        background: #059669 !important;
                        color: white !important;
                        border: none !important;
                        border-radius: 8px !important;
                        cursor: pointer !important;
                        font-size: 14px !important;
                        font-weight: 500 !important;
                        transition: background-color 0.2s !important;
                    " onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">✅ Gunakan Gambar Ini</button>

                    <button onclick="window.cancelPreview()" style="
                        display: inline-block !important;
                        padding: 12px 24px !important;
                        background: #dc2626 !important;
                        color: white !important;
                        border: none !important;
                        border-radius: 8px !important;
                        cursor: pointer !important;
                        font-size: 14px !important;
                        font-weight: 500 !important;
                        transition: background-color 0.2s !important;
                    " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">❌ Batal</button>
                </div>
            </div>
        </div>
    `;

    // Add to body (above everything)
    document.body.appendChild(modalPreview);

    // Store elements for global functions
    window.uploadElements = elements;
    window.uploadFileData = file;

    // Create global functions for preview actions
    window.confirmPreview = function() {
        console.log('✅ CONFIRM: User confirmed file selection');

        // Remove preview modal
        const preview = document.getElementById('simple-modal-preview');
        if (preview) {
            preview.remove();
        }

        // Show upload area again but with file info
        const elements = window.uploadElements;
        elements.uploadArea.classList.remove('hidden');
        elements.uploadArea.style.display = 'block';

        // Update upload area to show selected file info
        const uploadAreaContent = elements.uploadArea.querySelector('.text-center');
        if (uploadAreaContent) {
            uploadAreaContent.innerHTML = `
                <div style="
                    padding: 20px !important;
                    background: #f0fdf4 !important;
                    border: 2px solid #10b981 !important;
                    border-radius: 8px !important;
                    margin: 10px 0 !important;
                ">
                    <div style="color: #059669; font-size: 16px; font-weight: 600; margin-bottom: 10px;">
                        ✅ File Dipilih
                    </div>
                    <div style="color: #059669; font-size: 14px; margin-bottom: 5px;">
                        <strong>📁 File:</strong> ${window.uploadFileData.name}
                    </div>
                    <div style="color: #059669; font-size: 14px; margin-bottom: 15px;">
                        <strong>📏 Size:</strong> ${formatFileSize(window.uploadFileData.size)}
                    </div>
                    <button onclick="window.changeFile()" style="
                        background: #6b7280;
                        color: white;
                        padding: 8px 16px;
                        border-radius: 6px;
                        border: none;
                        cursor: pointer;
                        font-size: 14px;
                    ">🔄 Ganti File</button>
                </div>
            `;
        }

        console.log('✅ CONFIRM: File confirmed, upload area updated with file info');
    };

    window.cancelPreview = function() {
        console.log('❌ CANCEL: User cancelled file selection');

        // Remove preview modal
        const preview = document.getElementById('simple-modal-preview');
        if (preview) {
            preview.remove();
        }

        // Show upload area again
        const elements = window.uploadElements;
        elements.uploadArea.classList.remove('hidden');
        elements.uploadArea.style.display = 'block';

        // Clear file input and state
        clearFileInput(elements);
        uploadState.selectedFile = null;
        uploadState.previewUrl = null;

        // Clear ProgramManager
        if (window.programManager) {
            window.programManager.selectedImage = null;
            window.programManager.selectedImageFile = null;
            // Cancelling a new selection should not mark removal of existing image
            if (typeof window.programManager.imageRemoved === 'undefined') {
                window.programManager.imageRemoved = 0;
            }
        }

        console.log('❌ CANCEL: File cancelled, state cleared');
    };

    window.changeFile = function() {
        console.log('🔄 CHANGE: User wants to change file');
        // Trigger file input click
        const elements = window.uploadElements;
        if (elements.fileInput) {
            elements.fileInput.click();
        }
    };

    console.log('✅ SIMPLE MODAL: Preview created successfully with file info:', {
        fileName: file.name,
        fileSize: formatFileSize(file.size)
    });
}

// Clear file input
function clearFileInput(elements) {
    if (elements.fileInput) {
        elements.fileInput.value = '';
    }
}

// Clear image preview and reset to upload area
function clearImagePreview(elements) {
    console.log('🗑️ Clearing image preview');

    // Hide image preview area
    if (elements.imagePreview) {
        elements.imagePreview.classList.add('hidden');
    }

    // Show upload area
    if (elements.uploadArea) {
        elements.uploadArea.classList.remove('hidden');
    }

    // Clear file input
    clearFileInput(elements);

    // Reset upload state
    uploadState.selectedFile = null;
    uploadState.isProcessing = false;
    uploadState.hasSelectedFile = false;

    // Clear preview image source
    if (elements.previewImg) {
        elements.previewImg.src = '';
    }

    // Clear file info
    if (elements.fileName) {
        elements.fileName.textContent = '';
    }
    if (elements.fileSize) {
        elements.fileSize.textContent = '';
    }

    // Clear selectedImage in program manager if exists
    if (window.programManager) {
        window.programManager.selectedImage = null;
        window.programManager.selectedImageFile = null;
        // Mark that user explicitly removed existing image
        window.programManager.imageRemoved = 1;
    }

    console.log('✅ Image preview cleared successfully');
}

// Make clearImagePreview globally available
window.clearImagePreview = clearImagePreview;

// Format file size for display
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Make function globally available
window.setupModalUpload = setupModalUpload;

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { setupModalUpload };
}

console.log('✅ SIMPLE MODAL UPLOAD HANDLER: Initialization completed');
