<!-- User Management Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="pengguna" data-manager="PenggunaManager">
    <!-- Main Content Container -->
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="max-w-none space-y-6">

            <!-- Header Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">Manajemen Pengguna</h1>
                        <p class="text-gray-600">Kelola data pengguna dan monitor aktivitas pengguna Bina Ummah</p>
                        <div class="flex items-center mt-3 space-x-4">
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-calendar mr-2"></i>
                                <span id="lastUpdate" data-info="last-update">Terakhir diperbarui: <?= indo_datetime() ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 lg:mt-0 flex flex-wrap gap-3">
                        <button id="refreshBtn" data-action="refresh-data" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center">
                            <i class="fas fa-sync-alt mr-2"></i>Refresh
                        </button>
                        <button id="addUserBtn" data-action="add-user" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center">
                            <i class="fas fa-user-plus mr-2"></i>Tambah Pengguna
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Total Pengguna -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-users text-lg"></i>
                            </div>
                        </div>
                        <p class="text-blue-100 text-xs font-medium mb-1 text-center">Total Pengguna</p>
                        <p class="text-xl font-bold mb-2 text-center" id="totalUsers">0</p>
                    </div>
                </div>

                <!-- Pengguna Aktif -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-user-check text-lg"></i>
                            </div>
                        </div>
                        <p class="text-green-100 text-xs font-medium mb-1 text-center">Pengguna Aktif</p>
                        <p class="text-xl font-bold mb-2 text-center" id="activeUsers">0</p>
                    </div>
                </div>

                <!-- Admin -->
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-user-shield text-lg"></i>
                            </div>
                        </div>
                        <p class="text-purple-100 text-xs font-medium mb-1 text-center">Admin</p>
                        <p class="text-xl font-bold mb-2 text-center" id="adminUsers">0</p>
                        <div class="flex items-center justify-center text-xs">
                            <i class="fas fa-shield-alt mr-1"></i>
                            <span>Super & Staff</span>
                        </div>
                    </div>
                </div>

                <!-- 2FA Aktif -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-lock text-lg"></i>
                            </div>
                        </div>
                        <p class="text-orange-100 text-xs font-medium mb-1 text-center">2FA Aktif</p>
                        <p class="text-xl font-bold mb-2 text-center" id="users2FA">0</p>
                        <div class="flex items-center justify-center text-xs">
                            <i class="fas fa-key mr-1"></i>
                            <span>Keamanan tinggi</span>
                        </div>
                    </div>
                </div>


                <!-- Suspended -->
                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-user-times text-lg"></i>
                            </div>
                        </div>
                        <p class="text-red-100 text-xs font-medium mb-1 text-center">Suspended</p>
                        <p class="text-xl font-bold mb-2 text-center" id="suspendedUsers">0</p>
                        <div class="flex items-center justify-center text-xs">
                            <i class="fas fa-ban mr-1"></i>
                            <span>Tidak aktif</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Role Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                        <select id="roleFilter" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Semua Role</option>
                            <option value="superadmin">Super Admin</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select id="statusFilter" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Tidak Aktif</option>
                            <option value="ditangguhkan">Ditangguhkan</option>
                        </select>
                    </div>

                    <!-- 2FA Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">2FA</label>
                        <select id="twoFAFilter" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Semua</option>
                            <option value="enabled">Aktif</option>
                            <option value="disabled">Tidak Aktif</option>
                        </select>
                    </div>

                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cari</label>
                        <input type="text" id="searchUser" placeholder="Nama, email, atau phone..." class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg font-medium text-gray-900">Daftar Pengguna</h3>
                        <div class="text-sm text-gray-500">
                            Total: <span id="totalRecords">0</span> pengguna
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pengguna</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">2FA</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Login Terakhir</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="userTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Table content will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal Tambah Pengguna -->
<div id="addUserModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="addUserForm">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-bold text-gray-900">Tambah Pengguna Baru</h3>
                        <button type="button" id="closeAddUserModal" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" id="addFullName" name="nama_lengkap" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <!-- Photo Profile Upload -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Foto Profil</label>
                            <div class="space-y-2">
                                <div id="addPhotoPreviewList" class="flex flex-wrap items-center gap-3">
                                    <!-- Thumbnails will be injected here -->
                                </div>
                                <div>
                                    <input type="file" id="addPhotoFile" accept="image/*" class="hidden">
                                    <button type="button" data-target="addPhotoFile" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <i class="fas fa-camera mr-2"></i>Pilih Foto
                                    </button>
                                    <p class="text-xs text-gray-500 mt-1">Max 50KB, format: JPG, PNG, WEBP</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                            <input type="email" id="addEmail" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">No. WhatsApp <span class="text-red-500">*</span></label>
                            <input type="tel" id="addPhone" name="nomor_whatsapp" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="628123456789" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alamat <span class="text-red-500">*</span></label>
                            <textarea id="addAddress" name="alamat" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Masukkan alamat lengkap..." required></textarea>
                        </div>

                        <!-- Password Section -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input type="password" id="addPassword" name="password" placeholder="Masukkan password pengguna" class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <button type="button" data-action="toggleAddPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="addPasswordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input type="password" id="addConfirmPassword" placeholder="Konfirmasi password" class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <button type="button" data-action="toggleAddConfirmPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="addConfirmPasswordIcon"></i>
                                </button>
                            </div>
                            <div id="addPasswordMatchMessage" class="mt-1 text-sm"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Role <span class="text-red-500">*</span></label>
                            <select id="addRole" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">Pilih Role</option>
                                <option value="superadmin">Super Admin</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status <span class="text-red-500">*</span></label>
                            <select id="addStatus" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">Pilih Status</option>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Tidak Aktif</option>
                                <option value="ditangguhkan">Ditangguhkan</option>
                            </select>
                        </div>

                        <!-- 2FA Configuration -->
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <div class="flex items-center justify-between mb-4">
                                <label class="flex items-center">
                                    <input type="checkbox" id="addTwoFA" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2 text-sm font-medium text-gray-700">Aktifkan 2FA Google Authenticator</span>
                                </label>
                                <i class="fas fa-shield-alt text-green-600"></i>
                            </div>

                            <div id="add2FASetup" class="hidden space-y-4">
                                <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                                    <div class="flex items-start">
                                        <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                                        <div class="text-sm text-blue-800">
                                            <p class="font-medium mb-2">Setup Google Authenticator:</p>
                                            <ol class="list-decimal list-inside space-y-1">
                                                <li>Download Google Authenticator di smartphone</li>
                                                <li>Scan QR Code yang ditampilkan</li>
                                                <li>Masukkan 6 digit kode verifikasi</li>
                                                <li>Simpan Recovery Codes dengan aman</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-center">
                                    <div class="bg-white p-6 rounded-lg border border-gray-300 inline-block">
                                        <div id="addQRCode" class="w-48 h-48 bg-gray-100 flex items-center justify-center border border-gray-200 rounded-lg">
                                            <i class="fas fa-qrcode text-4xl text-gray-400"></i>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-600 text-center mt-3">
                                        <i class="fas fa-mobile-alt mr-1"></i>
                                        Scan dengan Google Authenticator App
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Secret Key (Manual Entry)</label>
                                    <div class="flex">
                                        <input type="text" id="addSecretKey" class="flex-1 px-3 py-2 border border-gray-300 rounded-l-md bg-gray-50 text-xs font-mono" readonly>
                                        <button type="button" data-action="copySecretKey" data-mode="add" class="px-3 py-2 bg-gray-200 border border-l-0 border-gray-300 rounded-r-md hover:bg-gray-300 text-sm">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Gunakan jika tidak bisa scan QR Code</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Kode Verifikasi <span class="text-red-500">*</span></label>
                                    <input type="text" id="addVerificationCode" placeholder="Masukkan 6 digit kode dari app" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-center text-lg font-mono" maxlength="6" pattern="[0-9]{6}">
                                    <p class="text-xs text-gray-500 mt-1">Masukkan kode 6 digit dari Google Authenticator</p>
                                </div>

                                <div class="bg-yellow-50 rounded-lg p-3 border border-yellow-200">
                                    <div class="flex items-start">
                                        <i class="fas fa-exclamation-triangle text-yellow-600 mt-0.5 mr-3"></i>
                                        <div class="text-sm text-yellow-800">
                                            <p class="font-medium">Recovery Codes:</p>
                                            <div id="addRecoveryCodes" class="mt-2 p-2 bg-white rounded border text-xs font-mono">
                                                <!-- Recovery codes akan di-generate di sini -->
                                            </div>
                                            <p class="mt-2 text-xs">Simpan codes ini di tempat yang aman! Gunakan jika kehilangan akses ke phone.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm">
                        <i class="fas fa-save mr-2"></i>Simpan
                    </button>
                    <button type="button" id="cancelAddUser" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div id="editUserModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="editUserForm">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-bold text-gray-900">Edit Pengguna</h3>
                        <button type="button" id="closeEditUserModal" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <input type="hidden" id="editUserId">

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" id="editFullName" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <!-- Photo Profile Edit -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Foto Profil</label>
                            <div class="space-y-2">
                                <div id="editPhotoPreviewList" class="flex flex-wrap items-center gap-3">
                                    <!-- Existing + New thumbnails unified here -->
                                </div>
                                <div>
                                    <input type="file" id="editPhotoInput" accept="image/*" class="hidden">
                                    <button type="button" id="editSelectPhotoBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors text-sm">
                                        <i class="fas fa-camera mr-1"></i> Pilih Foto
                                    </button>
                                    <p class="text-xs text-gray-500 mt-1">Max 50KB, format: JPG, PNG, WEBP</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                            <input type="email" id="editEmail" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">No. WhatsApp <span class="text-red-500">*</span></label>
                            <input type="tel" id="editPhone" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alamat <span class="text-red-500">*</span></label>
                            <textarea id="editAddress" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Masukkan alamat lengkap..." required></textarea>
                        </div>

                        <!-- Password Section (disembunyikan - gunakan tombol Reset Password) -->
                        <div class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Password Baru
                                <span class="text-gray-500 text-xs">(Kosongkan jika tidak ingin mengubah)</span>
                            </label>
                            <div class="relative">
                                <input type="password" id="editPassword" name="password" placeholder="Masukkan password baru (opsional)" autocomplete="new-password" class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <button type="button" data-action="toggleEditPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="editPasswordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Role <span class="text-red-500">*</span></label>
                            <select id="editRole" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">Pilih Role</option>
                                <option value="superadmin">Super Admin</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status <span class="text-red-500">*</span></label>
                            <select id="editStatus" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">Pilih Status</option>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Tidak Aktif</option>
                                <option value="ditangguhkan">Ditangguhkan</option>
                            </select>
                        </div>

                        <!-- 2FA Configuration -->
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <div class="flex items-center justify-between mb-4">
                                <label class="flex items-center">
                                    <input type="checkbox" id="editTwoFA" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2 text-sm font-medium text-gray-700">Aktifkan 2FA Google Authenticator</span>
                                </label>
                                <i class="fas fa-shield-alt text-green-600"></i>
                            </div>

                            <div id="editCurrentTwoFA" class="hidden mb-4">
                                <div class="bg-green-50 rounded-lg p-3 border border-green-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <i class="fas fa-check-circle text-green-600 mr-2"></i>
                                            <span class="text-sm text-green-800 font-medium">2FA sudah aktif</span>
                                        </div>
                                        <button type="button" data-action="resetTwoFA" data-mode="edit" class="text-sm text-red-600 hover:text-red-800">
                                            <i class="fas fa-redo mr-1"></i>Reset 2FA
                                        </button>
                                    </div>
                                    <p class="text-xs text-green-700 mt-1">Last setup: <span id="editTwoFADate">-</span></p>
                                </div>
                            </div>

                            <div id="edit2FASetup" class="hidden space-y-4">
                                <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                                    <div class="flex items-start">
                                        <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                                        <div class="text-sm text-blue-800">
                                            <p class="font-medium mb-2">Setup Google Authenticator:</p>
                                            <ol class="list-decimal list-inside space-y-1">
                                                <li>Download Google Authenticator di smartphone</li>
                                                <li>Scan QR Code yang ditampilkan</li>
                                                <li>Masukkan 6 digit kode verifikasi</li>
                                                <li>Simpan Recovery Codes dengan aman</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-center">
                                    <div class="bg-white p-6 rounded-lg border border-gray-300 inline-block">
                                        <div id="editQRCode" class="w-48 h-48 bg-gray-100 flex items-center justify-center border border-gray-200 rounded-lg">
                                            <i class="fas fa-qrcode text-4xl text-gray-400"></i>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-600 text-center mt-3">
                                        <i class="fas fa-mobile-alt mr-1"></i>
                                        Scan dengan Google Authenticator App
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Secret Key (Manual Entry)</label>
                                    <div class="flex">
                                        <input type="text" id="editSecretKey" class="flex-1 px-3 py-2 border border-gray-300 rounded-l-md bg-gray-50 text-xs font-mono" readonly>
                                        <button type="button" data-action="copySecretKey" data-mode="edit" class="px-3 py-2 bg-gray-200 border border-l-0 border-gray-300 rounded-r-md hover:bg-gray-300 text-sm">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Gunakan jika tidak bisa scan QR Code</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Kode Verifikasi <span class="text-red-500">*</span></label>
                                    <input type="text" id="editVerificationCode" placeholder="Masukkan 6 digit kode dari app" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-center text-lg font-mono" maxlength="6" pattern="[0-9]{6}">
                                    <p class="text-xs text-gray-500 mt-1">Masukkan kode 6 digit dari Google Authenticator</p>
                                </div>

                                <div class="bg-yellow-50 rounded-lg p-3 border border-yellow-200">
                                    <div class="flex items-start">
                                        <i class="fas fa-exclamation-triangle text-yellow-600 mt-0.5 mr-3"></i>
                                        <div class="text-sm text-yellow-800">
                                            <p class="font-medium">Recovery Codes:</p>
                                            <div id="editRecoveryCodes" class="mt-2 p-2 bg-white rounded border text-xs font-mono">
                                                <!-- Recovery codes akan di-generate di sini -->
                                            </div>
                                            <p class="mt-2 text-xs">Simpan codes ini di tempat yang aman! Gunakan jika kehilangan akses ke phone.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm">
                        <i class="fas fa-save mr-2"></i>Update
                    </button>
                    <button type="button" id="editResetPasswordBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-orange-600 text-base font-medium text-white hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:ml-3 sm:w-auto sm:text-sm">
                        <i class="fas fa-key mr-2"></i>Reset Password
                    </button>
                    <button type="button" id="cancelEditUser" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->

