<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->

<style>
/* Upload area styling */
.upload-area {
    border: 2px dashed #d1d5db;
    transition: all 0.3s ease;
}

.upload-area:hover {
    border-color: #3b82f6;
    background-color: #f8fafc;
}

.upload-area.dragover {
    border-color: #3b82f6;
    background-color: #eff6ff;
}

/* Toggle switch styling - Responsive */
.toggle-switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 28px;
    flex-shrink: 0;
}

/* Medium screens and up */
@media (min-width: 768px) {
    .toggle-switch {
        width: 60px;
        height: 34px;
    }
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 28px;
}

/* Medium screens and up */
@media (min-width: 768px) {
    .slider {
        border-radius: 34px;
    }
}

.slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

/* Medium screens and up */
@media (min-width: 768px) {
    .slider:before {
        height: 26px;
        width: 26px;
    }
}

input:checked + .slider {
    background-color: #3b82f6;
}

input:checked + .slider:before {
    transform: translateX(22px);
}

/* Medium screens and up */
@media (min-width: 768px) {
    input:checked + .slider:before {
        transform: translateX(26px);
    }
}

/* Focus states for accessibility */
.toggle-switch input:focus + .slider {
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.5);
}

/* Mobile-specific toggle container improvements */
@media (max-width: 767px) {
    .payment-method-header {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 0.75rem;
    }

    .payment-toggle-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 0.5rem;
        background-color: #f9fafb;
        border-radius: 0.5rem;
    }

    .payment-status-text {
        font-size: 0.875rem;
        font-weight: 500;
    }
}

/* Tab styling */
.tab-button {
    transition: all 0.3s ease;
}

.tab-button.active {
    border-bottom-color: #3b82f6;
    color: #3b82f6;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

/* File preview styling */
.file-preview {
    max-width: 200px;
    max-height: 150px;
    object-fit: contain;
    border-radius: 8px;
    border: 2px solid #e5e7eb;
}
</style>

<!-- Pengaturan Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="pengaturan" data-manager="PengaturanManager">
    <!-- Main Content Container -->
    <div class="px-3 sm:px-4 md:px-6 lg:px-8 py-4 sm:py-6">
        <div class="max-w-none space-y-4 sm:space-y-6">
            <!-- Header Section -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:px-6 lg:px-8">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
                        <div class="flex-1 min-w-0">
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 truncate">Pengaturan Sistem</h1>
                            <p class="mt-1 text-sm text-gray-600">Kelola pengaturan umum dan pembayaran sistem Bina Ummah</p>
                        </div>
                        <!-- Global save removed; per-tab save buttons now inside each tab -->
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="bg-white shadow rounded-lg">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8 px-6">
                        <button id="tabUmum" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300 active">
                            <i class="fas fa-cog mr-2"></i>Umum
                        </button>
                        <button id="tabPembayaran" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                            <i class="fas fa-credit-card mr-2"></i>Pembayaran
                        </button>
                    </nav>
                </div>
            </div>

            <!-- Tab Content Container -->
            <div class="bg-white shadow rounded-lg">
                <!-- Tab Umum Content -->
                <div id="contentUmum" class="tab-content active p-6">
                    <div class="space-y-8">
                        <!-- Hero Carousel Images -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-6">Hero Section Carousel</h3>
                            <p class="text-sm text-gray-600 mb-4">Upload gambar hero untuk halaman beranda (maks 2MB, PNG/JPG). Mengupload baru akan menggantikan hero lama. <span class="font-semibold text-red-600">Tombol Simpan tidak diperlukan untuk gambar; perubahan langsung tersimpan.</span></p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <!-- Hero 1 -->
                                <div class="space-y-3">
                                    <label class="block text-sm font-medium text-gray-700">Hero 1</label>
                                    <div class="flex items-center space-x-4">
                                        <div id="currentHero1" class="w-32 h-20 bg-white border border-gray-300 rounded-lg flex items-center justify-center overflow-hidden">
                                            <span class="text-xs text-gray-400">Belum ada</span>
                                        </div>
                                    </div>
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-4 text-center bg-white hover:bg-gray-50 transition-colors cursor-pointer" data-upload-for="hero1Input">
                                        <input type="file" id="hero1Input" class="hidden" accept="image/png,image/jpeg">
                                        <i class="fas fa-image text-2xl text-gray-400 mb-2"></i>
                                        <p class="text-xs text-gray-600">Klik / drag & drop</p>
                                    </div>
                                    <button type="button" class="mt-1 inline-flex items-center px-2 py-1 rounded bg-red-600 text-white text-xs hover:bg-red-700" data-delete-hero="hero_1"><i class="fas fa-trash-alt mr-1"></i>Hapus Hero 1</button>
                                    <p id="hero1FileName" class="text-xs text-gray-500 hidden"></p>
                                </div>
                                <!-- Hero 2 -->
                                <div class="space-y-3">
                                    <label class="block text-sm font-medium text-gray-700">Hero 2</label>
                                    <div class="flex items-center space-x-4">
                                        <div id="currentHero2" class="w-32 h-20 bg-white border border-gray-300 rounded-lg flex items-center justify-center overflow-hidden">
                                            <span class="text-xs text-gray-400">Belum ada</span>
                                        </div>
                                    </div>
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-4 text-center bg-white hover:bg-gray-50 transition-colors cursor-pointer" data-upload-for="hero2Input">
                                        <input type="file" id="hero2Input" class="hidden" accept="image/png,image/jpeg">
                                        <i class="fas fa-image text-2xl text-gray-400 mb-2"></i>
                                        <p class="text-xs text-gray-600">Klik / drag & drop</p>
                                    </div>
                                    <button type="button" class="mt-1 inline-flex items-center px-2 py-1 rounded bg-red-600 text-white text-xs hover:bg-red-700" data-delete-hero="hero_2"><i class="fas fa-trash-alt mr-1"></i>Hapus Hero 2</button>
                                    <p id="hero2FileName" class="text-xs text-gray-500 hidden"></p>
                                </div>
                                <!-- Hero 3 -->
                                <div class="space-y-3">
                                    <label class="block text-sm font-medium text-gray-700">Hero 3</label>
                                    <div class="flex items-center space-x-4">
                                        <div id="currentHero3" class="w-32 h-20 bg-white border border-gray-300 rounded-lg flex items-center justify-center overflow-hidden">
                                            <span class="text-xs text-gray-400">Belum ada</span>
                                        </div>
                                    </div>
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-4 text-center bg-white hover:bg-gray-50 transition-colors cursor-pointer" data-upload-for="hero3Input">
                                        <input type="file" id="hero3Input" class="hidden" accept="image/png,image/jpeg">
                                        <i class="fas fa-image text-2xl text-gray-400 mb-2"></i>
                                        <p class="text-xs text-gray-600">Klik / drag & drop</p>
                                    </div>
                                    <button type="button" class="mt-1 inline-flex items-center px-2 py-1 rounded bg-red-600 text-white text-xs hover:bg-red-700" data-delete-hero="hero_3"><i class="fas fa-trash-alt mr-1"></i>Hapus Hero 3</button>
                                    <p id="hero3FileName" class="text-xs text-gray-500 hidden"></p>
                                </div>
                            </div>
                        </div>

                        <!-- Logo Settings -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-6">Pengaturan Logo</h3>
                            <p class="text-xs text-gray-600 mb-4">Mengupload logo baru otomatis menghapus logo lama. Gunakan tombol Hapus untuk mengosongkan.</p>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <!-- Logo Utama -->
                                <div class="space-y-4">
                                    <label class="block text-sm font-medium text-gray-700">
                                        Logo Utama
                                        <span class="text-red-500">*</span>
                                    </label>

                                    <!-- Current Logo Preview -->
                                    <div class="flex items-center space-x-4">
                                        <div id="currentLogoMain" class="w-20 h-20 bg-white border border-gray-300 rounded-lg flex items-center justify-center">
                                            <img src="assets/images/logo-bmt-bina-ummah.png" alt="Logo Utama" class="max-w-full max-h-full object-contain">
                                        </div>
                                        <div class="text-sm text-gray-600">
                                            <p class="font-medium">Logo saat ini</p>
                                            <p class="text-xs">Rekomendasi: 200x200px, PNG/JPG</p>
                                        </div>
                                    </div>

                                    <!-- Upload Area -->
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-6 text-center bg-white hover:bg-gray-50 transition-colors cursor-pointer" data-upload-for="logoMainInput">
                                        <input type="file" id="logoMainInput" class="hidden" accept="image/*">
                                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                        <p class="text-sm text-gray-600 mb-2">
                                            <span class="font-medium text-blue-600">Klik untuk upload</span> atau drag & drop
                                        </p>
                                        <p class="text-xs text-gray-500">PNG, JPG maksimal 2MB</p>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <p id="mainLogoFileName" class="text-sm text-gray-500 hidden"></p>
                                        <button type="button" id="deleteLogoUtamaBtn" class="inline-flex items-center px-2 py-1 rounded bg-red-600 text-white text-xs hover:bg-red-700"><i class="fas fa-trash-alt mr-1"></i>Hapus</button>
                                    </div>
                                </div>

                                <!-- Logo Partner -->
                                <div class="space-y-4">
                                    <label class="block text-sm font-medium text-gray-700">
                                        Logo Partner
                                        <span class="text-red-500">*</span>
                                    </label>

                                    <!-- Current Logo Preview -->
                                    <div class="flex items-center space-x-4">
                                        <div id="currentLogoPartner" class="w-20 h-20 bg-white border border-gray-300 rounded-lg flex items-center justify-center">
                                            <img src="assets/images/logo-dompet-dhuafa.png" alt="Logo Partner" class="max-w-full max-h-full object-contain">
                                        </div>
                                        <div class="text-sm text-gray-600">
                                            <p class="font-medium">Logo partner saat ini</p>
                                            <p class="text-xs">Rekomendasi: 200x200px, PNG/JPG</p>
                                        </div>
                                    </div>

                                    <!-- Upload Area -->
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-6 text-center bg-white hover:bg-gray-50 transition-colors cursor-pointer" data-upload-for="logoPartnerInput">
                                        <input type="file" id="logoPartnerInput" class="hidden" accept="image/*">
                                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                        <p class="text-sm text-gray-600 mb-2">
                                            <span class="font-medium text-blue-600">Klik untuk upload</span> atau drag & drop
                                        </p>
                                        <p class="text-xs text-gray-500">PNG, JPG maksimal 2MB</p>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <p id="partnerLogoFileName" class="text-sm text-gray-500 hidden"></p>
                                        <button type="button" id="deleteLogoPartnerBtn" class="inline-flex items-center px-2 py-1 rounded bg-red-600 text-white text-xs hover:bg-red-700"><i class="fas fa-trash-alt mr-1"></i>Hapus</button>
                                    </div>
                            </div>
                            <div class="flex justify-end mt-4">
                                <button type="button" id="saveLogoSection" class="inline-flex items-center px-4 py-2 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700"><i class="fas fa-save mr-2"></i>Simpan Logo</button>
                                </div>
                        </div>
                        </div>

                        <!-- Social Media & Contact -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-6">Media Sosial & Kontak</h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- YouTube -->
                                <div>
                                    <label for="youtubeUrl" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fab fa-youtube text-red-600 mr-2"></i>
                                        URL YouTube
                                    </label>
                                    <input type="url" id="youtubeUrl" name="youtubeUrl"
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                           placeholder="https://youtube.com/@bmtbinaummah"
                                           value="https://youtube.com/@bmtbinaummah">
                                </div>

                                <!-- Facebook -->
                                <div>
                                    <label for="facebookUrl" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fab fa-facebook text-blue-600 mr-2"></i>
                                        URL Facebook
                                    </label>
                                    <input type="url" id="facebookUrl" name="facebookUrl"
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                           placeholder="https://facebook.com/bmtbinaummah"
                                           value="https://facebook.com/bmtbinaummah">
                                </div>

                                <!-- Instagram -->
                                <div>
                                    <label for="instagramUrl" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fab fa-instagram text-pink-600 mr-2"></i>
                                        URL Instagram
                                    </label>
                                    <input type="url" id="instagramUrl" name="instagramUrl"
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                           placeholder="https://instagram.com/bmtbinaummah"
                                           value="https://instagram.com/bmtbinaummah">
                                </div>

                                <!-- WhatsApp -->
                                <div>
                                    <label for="whatsappNumber" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fab fa-whatsapp text-green-600 mr-2"></i>
                                        Nomor WhatsApp
                                    </label>
                                    <input type="tel" id="whatsappNumber" name="whatsappNumber"
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                           placeholder="628123456789"
                                           value="628123456789">
                                    <p class="mt-1 text-xs text-gray-500">Format: 628xxxxxxxxx (tanpa tanda +)</p>
                                </div>
                            </div>
                            <div class="flex justify-end mt-4">
                                <button type="button" id="saveSocialSection" class="inline-flex items-center px-4 py-2 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700"><i class="fas fa-save mr-2"></i>Simpan Media Sosial</button>
                            </div>
                        </div>

                        <!-- Google Maps & Address -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-6">Lokasi & Alamat</h3>

                            <div class="space-y-6">
                                <!-- Google Maps URL -->
                                <div>
                                    <label for="googleMapsUrl" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-map-marker-alt text-red-600 mr-2"></i>
                                        URL Google Maps
                                    </label>
                                    <input type="url" id="googleMapsUrl" name="googleMapsUrl"
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                           placeholder="https://maps.google.com/..."
                                           value="https://maps.google.com/...">
                                    <p class="mt-1 text-xs text-gray-500">Copy URL dari Google Maps untuk lokasi kantor</p>
                                </div>

                                <!-- Address -->
                                <div>
                                    <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-building text-gray-600 mr-2"></i>
                                        Alamat Lengkap
                                    </label>
                                    <textarea id="address" name="address" rows="4"
                                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                              placeholder="Masukkan alamat lengkap kantor...">Jl. Raya Bina Ummah No. 123
Kelurahan Sejahtera, Kecamatan Maju
Kota Berkah, Jawa Barat 12345</textarea>
                                </div>
                            </div>
                            <div class="flex justify-end mt-4">
                                <button type="button" id="saveLocationSection" class="inline-flex items-center px-4 py-2 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700"><i class="fas fa-save mr-2"></i>Simpan Lokasi & Alamat</button>
                            </div>
                        </div>

                        <!-- Kategori (Dinamis) -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-6">Kategori</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="md:col-span-2">
                                    <label for="kategoriDropdown" class="block text-sm font-medium text-gray-700 mb-2">Pilih Kategori</label>
                                    <div class="flex gap-2">
                                        <select id="kategoriDropdown" class="flex-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                            <option value="">Memuat...</option>
                                        </select>
                                        <button id="deleteKategoriBtn" type="button" class="inline-flex items-center px-3 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 focus:outline-none" title="Hapus kategori terpilih">
                                            Hapus
                                        </button>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Pilih kategori lalu klik Hapus untuk menghapusnya.</p>
                                </div>
                                <div class="md:col-span-1">
                                    <label for="kategoriBaru" class="block text-sm font-medium text-gray-700 mb-2">Tambah Kategori Baru</label>
                                    <div class="flex gap-2">
                                        <input type="text" id="kategoriBaru" class="flex-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="Nama kategori baru">
                                        <button id="addKategoriBtn" class="inline-flex items-center px-3 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none">
                                            Tambah
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Removed global Simpan Umum button (digantikan per section) -->
                    </div>
                </div>

                <!-- Tab Pembayaran Content -->
                <div id="contentPembayaran" class="tab-content p-6">
                    <div class="space-y-6">
                        <!-- QRIS Dinamis -->
                        <div class="bg-white rounded-lg border border-gray-200 p-6">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-qrcode text-blue-600 text-xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-lg font-medium text-gray-900">QRIS Dinamis</h4>
                                        <p class="text-sm text-gray-600">QR Code yang dibuat otomatis sesuai nominal donasi</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <span id="qrisDinamisStatus" class="text-sm font-medium text-green-600">Aktif</span>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="qrisDinamisToggle" checked>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Settings untuk QRIS Dinamis -->
                            <div id="qrisDinamisSettings" class="border-t border-gray-200 pt-4">
                                <p class="text-sm text-gray-600 italic">Tidak ada konfigurasi tambahan yang diperlukan untuk QRIS Dinamis saat ini.</p>
                            </div>
                        </div>

                        <!-- QRIS Statis -->
                        <div class="bg-white rounded-lg border border-gray-200 p-6">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-qrcode text-purple-600 text-xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-lg font-medium text-gray-900">QRIS Statis</h4>
                                        <p class="text-sm text-gray-600">QR Code tetap untuk semua transaksi</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <span id="qrisStatisStatus" class="text-sm font-medium text-green-600">Aktif</span>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="qrisStatisToggle" checked>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Settings untuk QRIS Statis -->
                            <div id="qrisStatisSettings" class="border-t border-gray-200 pt-4">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Upload QR Code</label>
                                        <div class="flex items-center space-x-4">
                                            <div id="currentQRCode" class="w-20 h-20 bg-white border border-gray-300 rounded-lg flex items-center justify-center">
                                                <img src="assets/images/qris-statis.jpg" alt="QRIS Statis" class="w-full h-full object-cover rounded-lg">
                                            </div>
                                            <div class="flex-1">
                                                <input type="file" id="qrCodeInput" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                                <p class="mt-1 text-xs text-gray-500">PNG, JPG maksimal 2MB</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Rekening Bank (Dinamis) -->
                        <div class="bg-white rounded-lg border border-gray-200 p-6">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-university text-green-600 text-xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-lg font-medium text-gray-900">Rekening Bank</h4>
                                        <p class="text-sm text-gray-600">Kelola daftar rekening bank dari metode pembayaran</p>
                                    </div>
                                </div>
                            </div>

                            <div id="bankListContainer" class="space-y-4">
                                <!-- Daftar bank akan dirender dinamis oleh PengaturanManager.js -->
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button id="savePaymentSettings" class="inline-flex items-center px-5 py-2.5 rounded-md bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-save mr-2"></i>Simpan Pembayaran
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->

