import { BaseManager } from './BaseManager.js?v=20250813_1';
// Pengguna module polling-based (auto refresh removed; manual refresh only)

export class PenggunaManager extends BaseManager {
    constructor() {
        super();
        this.currentUsers = [];
        this.filteredUsers = [];
        this.isLoading = false;
        this.BASE = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
    }

    escapeHTML(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    sanitizeInput(val) {
        return this.escapeHTML(String(val || '').trim()).replace(/&lt;|&gt;/g, '');
    }

    getStatusLabel(status) {
        const map = { 'aktif': 'Aktif', 'nonaktif': 'Nonaktif', 'ditangguhkan': 'Ditangguhkan' };
        return map[status] || (status ? String(status) : 'Tidak Diketahui');
    }

    getStatusBadgeClass(status) {
        const s = (status || '').toLowerCase();
        if (s === 'aktif') return 'bg-green-100 text-green-800';
        if (s === 'nonaktif') return 'bg-gray-200 text-gray-600';
        if (s === 'ditangguhkan') return 'bg-red-100 text-red-700';
        return 'bg-gray-100 text-gray-500';
    }

    getRoleLabel(role) {
        const map = { 'superadmin': 'Super Admin', 'admin': 'Admin' };
        return map[role] || role || 'User';
    }

    getRoleBadgeClass(role) {
        const r = (role || '').toLowerCase();
        if (r === 'superadmin') return 'bg-purple-100 text-purple-700';
        if (r === 'admin') return 'bg-blue-100 text-blue-700';
        return 'bg-gray-100 text-gray-600';
    }

    formatDateTimeColon(dateString) {
        if (!dateString) return '-';
        let normalized = String(dateString)
            .replace(/\b(\d{1,2})\.(\d{2})\.(\d{2})\b/g, '$1:$2:$3')
            .replace(/\b(\d{1,2})\.(\d{2})(?=\D|$)/g, '$1:$2');
        let date = new Date(normalized);
        if (isNaN(date.getTime())) {
            date = new Date(normalized.replace(' ', 'T'));
        }
        if (isNaN(date.getTime())) return '-';
        const datePart = date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        return `${datePart}, ${String(date.getHours()).padStart(2,'0')}:${String(date.getMinutes()).padStart(2,'0')}`;
    }

    async init() {
        try {
            this.setupEventListeners();
            await this.forceReloadData();
            this.setupModals();
            this.setupFormValidation(); // No auto refresh
            window.penggunaManager = this;
            this.log('✅ PenggunaManager initialized');
        } catch (e) {
            this.error('❌ Error initializing PenggunaManager:', e);
            throw e;
        }
    }

    async forceReloadData() {
        this.log('🔄 Force reloading data');
        this.currentUsers = [];
        this.filteredUsers = [];
        await Promise.all([
            this.loadUsers(),
            this.loadRealStats?.()
        ]);
    }

    updateStatsCards(data) {
        try {
            document.getElementById('totalUsers').textContent = data.total_users || '0';
            document.getElementById('activeUsers').textContent = data.active_users || '0';
            document.getElementById('adminUsers').textContent = data.admin_users || '0';
            document.getElementById('users2FA').textContent = data.users_2fa || '0';
            document.getElementById('suspendedUsers').textContent = data.suspended_users || '0';
        } catch (_) {}
    }

    updateUserData(updates) {
        let changed = false;
        updates.forEach(update => {
            const idx = this.currentUsers.findIndex(u => u.id === update.user_id);
            if (idx !== -1 && update.last_login) {
                this.currentUsers[idx].last_login = update.last_login;
                changed = true;
            }
        });
        if (changed) this.renderUsersTable();
    }

    setupEventListeners() {
        const refreshBtn = document.getElementById('refreshBtn');
        refreshBtn?.addEventListener('click', async () => {
            this.log('🔄 Manual refresh triggered');
            await this.forceReloadData();
        });
        document.getElementById('addUserBtn')?.addEventListener('click', () => this.showAddUserModal());
        document.getElementById('roleFilter')?.addEventListener('change', () => this.applyFilters?.());
        document.getElementById('statusFilter')?.addEventListener('change', () => this.applyFilters?.());
        document.getElementById('twoFAFilter')?.addEventListener('change', () => this.applyFilters?.());
        document.getElementById('searchUser')?.addEventListener('input', () => this.applyFilters?.());
    }

    async loadUsers() {
        this.isLoading = true;
        try {
            const url = `${this.BASE}api/pengguna/?limit=500&page=1`;
            this.log('📥 Fetching users from:', url);
            const response = await fetch(url, { credentials: 'same-origin' });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const result = await response.json();
            if (!result.success) {
                throw new Error(result.message || 'Gagal memuat pengguna');
            }
            const rawUsers = Array.isArray(result.data) ? result.data : (result.data?.data || []);
            this.currentUsers = rawUsers.map(u => ({
                id: u.id ?? u.user_id ?? 0,
                full_name: u.full_name || u.nama_lengkap || '',
                email: u.email || '',
                phone: u.phone || u.nomor_whatsapp || '',
                address: u.address || u.alamat || '',
                role: (u.role || '').toLowerCase(),
                status: (u.status || '').toLowerCase(),
                photo_profile: u.foto_profil || u.photo_profile || '',
                two_fa_enabled: !!(u.two_fa_enabled || u.google_2fa_enabled),
                two_fa_secret: u.two_fa_secret || u.google_2fa_secret || '',
                last_login: u.last_login || null,
                created_at: u.created_at || null,
                deactivated_at: u.deactivated_at || null,
                deactivation_reason: u.deactivation_reason || ''
            }));
            this.filteredUsers = [...this.currentUsers];
            this.renderUsersTable();
            this.updateStatsFromCurrentUsers();
            this.log(`✅ Loaded ${this.currentUsers.length} users`);
        } catch (err) {
            this.error('❌ Failed to load users:', err);
            const tbody = document.getElementById('userTableBody');
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-8 text-center text-red-500">Gagal memuat pengguna: ${this.escapeHTML(err.message)}</td></tr>`;
            }
        } finally {
            this.isLoading = false;
        }
    }

    viewUser(userId) {
        const user = this.currentUsers.find(u => u.id === userId);
        if (!user) return;
        const content = document.getElementById('viewUserContent');
        const safeFullName = this.escapeHTML(user.full_name);
        const safeEmail = this.escapeHTML(user.email);
        const safePhone = this.escapeHTML(user.phone);
        const safeAddress = this.escapeHTML(user.address);
        const safeRoleLabel = this.escapeHTML(this.getRoleLabel(user.role));
        const safeStatusLabel = this.escapeHTML(this.getStatusLabel(user.status));
        const safePhoto = user.photo_profile ? this.escapeHTML(user.photo_profile) : '';
        const safeDeactReason = this.escapeHTML(user.deactivation_reason || '');
        content.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="col-span-2 flex justify-center">
                    <div class="w-24 h-24 rounded-full overflow-hidden border-4 border-gray-200">
                        ${safePhoto
                            ? `<img src="${this.BASE}api/pengguna/profile-photo.php?f=${encodeURIComponent(safePhoto)}" alt="${safeFullName}" class="w-full h-full object-cover" referrerpolicy="no-referrer" decoding="async" loading="lazy" onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\\'w-full h-full bg-gray-200 flex items-center justify-center\\'><i class=\\'fas fa-user text-gray-400 text-2xl\\'></i></div>';">`
                            : '<div class="w-full h-full bg-gray-200 flex items-center justify-center"><i class="fas fa-user text-gray-400 text-2xl"></i></div>'}
                    </div>
                </div>
                <div><label class="block text-sm font-medium text-gray-700">Nama Lengkap</label><p class="mt-1 text-sm text-gray-900 break-words">${safeFullName}</p></div>
                <div><label class="block text-sm font-medium text-gray-700">Email</label><p class="mt-1 text-sm text-gray-900 break-words">${safeEmail}</p></div>
                <div><label class="block text-sm font-medium text-gray-700">No. WhatsApp</label><p class="mt-1 text-sm text-gray-900 break-words">${safePhone}</p></div>
                <div><label class="block text-sm font-medium text-gray-700">Role</label><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.getRoleBadgeClass(user.role)}">${safeRoleLabel}</span></div>
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700">Alamat</label><p class="mt-1 text-sm text-gray-900 break-words whitespace-pre-line">${safeAddress}</p></div>
                <div><label class="block text-sm font-medium text-gray-700">Status</label><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.getStatusBadgeClass(user.status)}">${safeStatusLabel}</span></div>
                <div><label class="block text-sm font-medium text-gray-700">2FA Status</label><div class="flex items-center mt-1">${user.two_fa_enabled ? '<i class="fas fa-shield-alt text-green-600 mr-2"></i><span class="text-sm text-green-600">Aktif</span>' : '<i class="fas fa-shield text-gray-400 mr-2"></i><span class="text-sm text-gray-500">Tidak Aktif</span>'}</div></div>
                <div><label class="block text-sm font-medium text-gray-700">Tanggal Dibuat</label><p class="mt-1 text-sm text-gray-900">${this.formatDateTime(user.created_at)}</p></div>
                <div><label class="block text-sm font-medium text-gray-700">Login Terakhir</label><p class="mt-1 text-sm text-gray-900">${user.last_login ? this.formatDateTime(user.last_login) : 'Belum pernah login'}</p></div>
                ${user.status === 'inactive' && user.deactivated_at ? `<div class="col-span-2"><label class="block text-sm font-medium text-gray-700">Tanggal Dinonaktifkan</label><p class="mt-1 text-sm text-gray-900">${this.formatDateTime(user.deactivated_at)}</p></div><div class=\"col-span-2\"><label class=\"block text-sm font-medium text-gray-700\">Alasan Penonaktifan</label><p class=\"mt-1 text-sm text-gray-900 break-words\">${safeDeactReason}</p></div>` : ''}
            </div>`;
        this.showViewUserModal();
    }

    updateStatsFromCurrentUsers() {
        // Fallback: calculate stats from loaded users
        const totalUsers = this.currentUsers.length;
        const activeUsers = this.currentUsers.filter(u => u.status === 'aktif').length;
        const adminUsers = this.currentUsers.filter(u => u.role === 'admin').length;
        const users2FA = this.currentUsers.filter(u => u.two_fa_enabled).length;

        const stats = {
            total_users: totalUsers,
            active_users: activeUsers,
            admin_users: adminUsers,
            users_2fa: users2FA,
            suspended_users: totalUsers - activeUsers
        };

        this.updateStatsCards(stats);
    }

    renderUsersTable() {
        const tbody = document.getElementById('userTableBody');
        if (!tbody) return;

        // Show loading skeleton if no data but loading
        if (this.filteredUsers.length === 0 && !this.isLoading) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                        <i class="fas fa-users text-4xl mb-3"></i>
                        <p>Tidak ada data pengguna</p>
                        <button onclick="penggunaManager.forceReloadData()" class="mt-2 text-primary-500 hover:text-primary-600">
                            <i class="fas fa-refresh mr-1"></i>
                            Muat Ulang
                        </button>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = this.filteredUsers.map(user => `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            ${user.photo_profile ?
                                `<img src="${this.BASE}api/pengguna/profile-photo.php?f=${encodeURIComponent(this.escapeHTML(user.photo_profile))}"
                                     alt="${this.escapeHTML(user.full_name)}"
                                     class="h-10 w-10 rounded-full object-cover"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'; console.warn('Photo not found: ${this.escapeHTML(user.photo_profile)}');">
                                <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center" style="display:none;">
                                    <i class="fas fa-user text-gray-500"></i>
                                </div>` :
                                `<div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center">
                                    <i class="fas fa-user text-gray-500"></i>
                                </div>`
                            }
                        </div>
                        <div class="ml-4">
                            <div class="flex items-center">
                                <div class="text-sm font-medium text-gray-900">${this.escapeHTML(user.full_name)}</div>
                            </div>
                            <div class="text-sm text-gray-500">${this.escapeHTML(user.email)}</div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.getRoleBadgeClass(user.role)}">
                        ${this.escapeHTML(this.getRoleLabel(user.role))}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.getStatusBadgeClass(user.status)}">
                        ${this.escapeHTML(this.getStatusLabel(user.status))}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                    ${user.two_fa_enabled
                        ? '<i class="fas fa-shield-alt text-green-600" title="2FA Aktif"></i>'
                        : '<i class="fas fa-shield text-gray-400" title="2FA Tidak Aktif"></i>'
                    }
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${user.last_login ? this.formatDateTimeColon(user.last_login) : '-'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex items-center space-x-2">
                        <button onclick="penggunaManager.viewUser(${user.id})"
                                class="text-blue-600 hover:text-blue-900 p-1 rounded" title="Lihat Detail">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button onclick="penggunaManager.editUser(${user.id})"
                                class="text-green-600 hover:text-green-900 p-1 rounded" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        ${this.generateStatusButton(user)}
                        <button onclick="penggunaManager.deleteUser(${user.id}, '${user.full_name.replace(/'/g, "\\'")}')"
                                class="text-red-600 hover:text-red-900 p-1 rounded" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    getRoleBadgeClass(role) {
        const classes = {
            'superadmin': 'bg-purple-100 text-purple-800',
            'admin': 'bg-blue-100 text-blue-800',
            'super_admin': 'bg-purple-100 text-purple-800', // fallback for old data
            'staff': 'bg-green-100 text-green-800',
            'user': 'bg-gray-100 text-gray-800'
        };
        return classes[role?.toLowerCase()] || 'bg-gray-100 text-gray-800';
    }

    getRoleLabel(role) {
        const labels = {
            'superadmin': 'SUPERADMIN',
            'admin': 'ADMIN',
            'super_admin': 'SUPERADMIN', // fallback for old data
            'staff': 'STAFF',
            'user': 'USER'
        };
        return labels[role?.toLowerCase()] || role?.toUpperCase() || '';
    }

    getStatusBadgeClass(status) {
        const classes = {
            'aktif': 'bg-green-100 text-green-800',
            'nonaktif': 'bg-red-100 text-red-800',
            'ditangguhkan': 'bg-yellow-100 text-yellow-800',
            'suspended': 'bg-yellow-100 text-yellow-800' // fallback for old data
        };
        return classes[status?.toLowerCase()] || 'bg-gray-100 text-gray-800';
    }

    getStatusLabel(status) {
        const labels = {
            'aktif': 'AKTIF',
            'nonaktif': 'TIDAK AKTIF',
            'ditangguhkan': 'DITANGGUHKAN',
            'suspended': 'DITANGGUHKAN' // fallback for old data
        };
        return labels[status?.toLowerCase()] || status?.toUpperCase() || '';
    }    generateStatusButton(user) {
        const status = user.status?.toLowerCase();

        if (status === 'aktif' || status === 'active') {
            return `<button onclick="penggunaManager.deactivateUser(${user.id}, '${user.full_name.replace(/'/g, "\\'")}')"
                            class="text-orange-600 hover:text-orange-900 p-1 rounded" title="Nonaktifkan User">
                        <i class="fas fa-user-times"></i>
                    </button>`;
        } else {
            return `<button onclick="penggunaManager.activateUser(${user.id}, '${user.full_name.replace(/'/g, "\\'")}')"
                            class="text-green-600 hover:text-green-900 p-1 rounded" title="Aktifkan User">
                        <i class="fas fa-user-check"></i>
                    </button>`;
        }
    }

    applyFilters() {
        const roleFilter = document.getElementById('roleFilter')?.value || '';
        const statusFilter = document.getElementById('statusFilter')?.value || '';
        const twoFAFilter = document.getElementById('twoFAFilter')?.value || '';
        const searchTerm = document.getElementById('searchUser')?.value?.toLowerCase() || '';

        this.filteredUsers = this.currentUsers.filter(user => {
            const matchRole = !roleFilter || user.role === roleFilter;
            const matchStatus = !statusFilter || user.status?.toLowerCase() === statusFilter.toLowerCase();
            const matchTwoFA = !twoFAFilter ||
                (twoFAFilter === 'enabled' && user.two_fa_enabled) ||
                (twoFAFilter === 'disabled' && !user.two_fa_enabled);
            const matchSearch = !searchTerm ||
                user.full_name.toLowerCase().includes(searchTerm) ||
                user.email.toLowerCase().includes(searchTerm) ||
                user.phone.includes(searchTerm);

            return matchRole && matchStatus && matchTwoFA && matchSearch;
        });

        this.renderUsersTable();
        // Jangan menimpa totalRecords dengan jumlah hasil filter.
        // Header harus merefleksikan total pengguna dari DB.
    }

    setupModals() {
        this.setupAddUserModal();
        this.setupEditUserModal();
        this.setupViewUserModal();
        this.setupDeactivationModal();
        this.setupResetPasswordModal();
        this.setupCopyButton();
    }

    setupAddUserModal() {
        // Close modal events
        document.getElementById('closeAddUserModal')?.addEventListener('click', () => this.hideAddUserModal());
        document.getElementById('cancelAddUser')?.addEventListener('click', () => this.hideAddUserModal());

        // Photo upload
        this.setupPhotoUpload('add');

        // Password visibility toggles
        this.setupPasswordToggle('add');

        // 2FA toggle
        const twoFAToggle = document.getElementById('addTwoFA');
        if (twoFAToggle) {
            twoFAToggle.addEventListener('change', async (e) => {
                const setup = document.getElementById('add2FASetup');
                if (e.target.checked) {
                    setup?.classList.remove('hidden');
                    try {
                        await this.generate2FASetup('add');
                    } catch (error) {
                        this.error('Error generating 2FA setup:', error);
                        e.target.checked = false;
                        setup?.classList.add('hidden');
                        this.showError('Gagal menyiapkan 2FA. Silakan coba lagi.');
                    }
                } else {
                    setup?.classList.add('hidden');
                    this.clear2FASetup('add');
                }
            });
        }

        // Form submit
        document.getElementById('addUserForm')?.addEventListener('submit', (e) => this.handleAddUser(e));
    }

    setupEditUserModal() {
        // Close modal events
        document.getElementById('closeEditUserModal')?.addEventListener('click', () => this.hideEditUserModal());
        document.getElementById('cancelEditUser')?.addEventListener('click', () => this.hideEditUserModal());

        // Reset Password button
        document.getElementById('editResetPasswordBtn')?.addEventListener('click', () => {
            const userId = document.getElementById('editUserId').value;
            if (userId) {
                document.getElementById('resetPasswordUserId').value = userId;
                this.hideEditUserModal();
                this.showResetPasswordModal();
            }
        });

        // Photo upload
        this.setupPhotoUpload('edit');

        // Password visibility toggles
        this.setupPasswordToggle('edit');

        // Password change handling
        const editPassword = document.getElementById('editPassword');
        editPassword?.addEventListener('input', (e) => {
            const confirmSection = document.getElementById('editConfirmPasswordSection');
            const strengthSection = document.getElementById('editPasswordStrengthSection');

            if (e.target.value.length > 0) {
                confirmSection?.classList.remove('hidden');
                strengthSection?.classList.remove('hidden');
                this.checkPasswordStrength(e.target.value, 'edit');
            } else {
                confirmSection?.classList.add('hidden');
                strengthSection?.classList.add('hidden');
            }
        });

        // 2FA toggle
        const twoFAToggle = document.getElementById('editTwoFA');
        twoFAToggle?.addEventListener('change', async (e) => {
            const setup = document.getElementById('edit2FASetup');
            const current = document.getElementById('editCurrentTwoFA');
            const hasExistingSecret = e.target.dataset.hasExistingSecret === 'true';
            const userId = document.getElementById('editUserId')?.value || 'unknown';

            this.log('🔐 2FA Toggle changed:', {
                checked: e.target.checked,
                hasExistingSecret: hasExistingSecret,
                userId: userId
            });

            if (e.target.checked) {
                // User wants to ENABLE 2FA
                if (hasExistingSecret) {
                    // User already has 2FA secret, just enable it (no need new setup)
                    this.log('✅ User has existing secret, just enabling 2FA');
                    current?.classList.remove('hidden');
                    setup?.classList.add('hidden');
                    // DON'T clear temp2FAData for existing users
                } else {
                    // User doesn't have 2FA secret, need new setup
                    this.log('🆕 User needs new 2FA setup');
                    current?.classList.add('hidden');
                    setup?.classList.remove('hidden');
                    await this.generate2FASetup('edit');  // Use async version
                }
            } else {
                // User wants to DISABLE 2FA
                this.log('❌ Disabling 2FA');
                current?.classList.add('hidden');
                setup?.classList.add('hidden');
                // Only clear temp2FAData if user doesn't have existing secret
                if (!hasExistingSecret) {
                    this.clear2FASetup('edit');
                }
            }
        });

        // Reset 2FA button
        const reset2FABtn = document.querySelector('[data-action="resetTwoFA"][data-mode="edit"]');
        reset2FABtn?.addEventListener('click', async () => {
            const result = await Swal.fire({
                title: 'Reset 2FA',
                text: 'Apakah Anda yakin ingin reset 2FA untuk pengguna ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#F59E0B',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal'
            });

            if (result.isConfirmed) {
                try {
                    const userId = document.getElementById('editUserId').value;

                    // Send reset request to server
                    const formData = new FormData();
                    formData.append('reset_2fa', 'true');

                    const response = await fetch(`${this.BASE}api/pengguna/${userId}/`, {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Reset 2FA - Clear ALL 2FA related fields and hidden elements
                        document.getElementById('editTwoFA').checked = false;
                        document.getElementById('editCurrentTwoFA')?.classList.add('hidden');
                        document.getElementById('edit2FASetup')?.classList.add('hidden');

                        // Clear all hidden input fields that might store 2FA data
                        const fieldsToReset = [
                            'editSecretKey',
                            'editQRCode',
                            'editRecoveryCodes',
                            'editVerificationCode',
                            'editTwoFADate'
                        ];

                        fieldsToReset.forEach(fieldId => {
                            const field = document.getElementById(fieldId);
                            if (field) {
                                if (field.tagName === 'INPUT') {
                                    field.value = '';
                                } else {
                                    field.innerHTML = '';
                                }
                            }
                        });

                        // Clear setup data properly
                        this.clear2FASetup('edit');
                        this.showSuccess('2FA berhasil direset. Menyiapkan setup 2FA baru...');

                        // Update toggle state to reflect no existing secret and prepare new setup immediately
                        const twoFAToggleEl = document.getElementById('editTwoFA');
                        const currentEl = document.getElementById('editCurrentTwoFA');
                        const setupEl = document.getElementById('edit2FASetup');

                        if (twoFAToggleEl) {
                            // Pastikan dianggap tidak punya secret lagi
                            twoFAToggleEl.dataset.hasExistingSecret = 'false';
                            // Aktifkan toggle agar user langsung dapat QR/code baru
                            twoFAToggleEl.checked = true;
                        }

                        // Tampilkan section setup baru, sembunyikan current
                        currentEl?.classList.add('hidden');
                        setupEl?.classList.remove('hidden');

                        // Generate 2FA setup baru (QR + recovery codes)
                        try {
                            await this.generate2FASetup('edit');
                        } catch (genErr) {
                            this.error('Gagal generate 2FA setup baru setelah reset:', genErr);
                            this.showError('Gagal menyiapkan 2FA baru setelah reset. Silakan toggle 2FA untuk mencoba lagi.');
                        }

                        // Reload user list & stats agar sinkron
                        await this.forceReloadData();
                    } else {
                        this.showError('Gagal mereset 2FA: ' + result.message);
                    }
                } catch (error) {
                    console.error('Reset 2FA error:', error);
                    this.showError('Terjadi kesalahan saat mereset 2FA');
                }
            }
        });

        // Form submit
        document.getElementById('editUserForm')?.addEventListener('submit', (e) => this.handleEditUser(e));
    }

    setupViewUserModal() {
        this.createViewUserModal();
    }

    createViewUserModal() {
        const modal = document.createElement('div');
        modal.id = 'viewUserModal';
        modal.className = 'fixed inset-0 z-50 overflow-y-auto hidden';
        modal.innerHTML = `
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-bold text-gray-900">Detail Pengguna</h3>
                            <button type="button" id="closeViewUserModal" class="text-gray-400 hover:text-gray-600">
                                <i class="fas fa-times text-xl"></i>
                            </button>
                        </div>

                        <div id="viewUserContent" class="space-y-6">
                            <!-- Content will be filled dynamically -->
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="button" id="closeViewUser" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Close events
        document.getElementById('closeViewUserModal')?.addEventListener('click', () => this.hideViewUserModal());
        document.getElementById('closeViewUser')?.addEventListener('click', () => this.hideViewUserModal());
    }

    setupDeactivationModal() {
        const modal = document.createElement('div');
        modal.id = 'deactivationModal';
        modal.className = 'fixed inset-0 z-50 overflow-y-auto hidden';
        modal.innerHTML = `
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <form id="deactivationForm">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <div class="flex items-center justify-between mb-6">
                                <h3 class="text-lg font-bold text-gray-900">Alasan Penonaktifan</h3>
                                <button type="button" id="closeDeactivationModal" class="text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>

                            <div class="space-y-4">
                                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                    <div class="flex">
                                        <i class="fas fa-exclamation-triangle text-red-600 mt-0.5 mr-3"></i>
                                        <div>
                                            <h4 class="text-sm font-medium text-red-800">Peringatan</h4>
                                            <p class="text-sm text-red-700 mt-1">Pengguna akan dinonaktifkan dan tidak dapat mengakses sistem.</p>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Alasan Penonaktifan <span class="text-red-500">*</span></label>
                                    <textarea id="deactivationReason" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Jelaskan alasan penonaktifan pengguna..." required></textarea>
                                </div>

                                <input type="hidden" id="deactivationUserId">
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                            <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                                <i class="fas fa-user-times mr-2"></i>Nonaktifkan
                            </button>
                            <button type="button" id="cancelDeactivation" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Events
        document.getElementById('closeDeactivationModal')?.addEventListener('click', () => this.hideDeactivationModal());
        document.getElementById('cancelDeactivation')?.addEventListener('click', () => this.hideDeactivationModal());
        document.getElementById('deactivationForm')?.addEventListener('submit', (e) => this.handleDeactivation(e));
    }

    setupResetPasswordModal() {
        const modal = document.createElement('div');
        modal.id = 'resetPasswordModal';
        modal.className = 'fixed inset-0 z-50 overflow-y-auto hidden';
        modal.innerHTML = `
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <form id="resetPasswordForm">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <div class="flex items-center justify-between mb-6">
                                <h3 class="text-lg font-bold text-gray-900">Reset Password</h3>
                                <button type="button" id="closeResetPasswordModal" class="text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>

                            <div class="space-y-4">
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                    <div class="flex">
                                        <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                                        <div>
                                            <h4 class="text-sm font-medium text-blue-800">Reset Password</h4>
                                            <p class="text-sm text-blue-700 mt-1">Password baru akan dikirim ke email pengguna.</p>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Password Baru <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <input type="password" id="resetNewPassword" class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                        <button type="button" data-action="toggleResetPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                            <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="resetPasswordIcon"></i>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password <span class="text-red-500">*</span></label>
                                    <input type="password" id="resetConfirmPassword" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                </div>

                                <input type="hidden" id="resetPasswordUserId">
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                            <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm">
                                <i class="fas fa-key mr-2"></i>Reset Password
                            </button>
                            <button type="button" id="cancelResetPassword" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Events
        document.getElementById('closeResetPasswordModal')?.addEventListener('click', () => this.hideResetPasswordModal());
        document.getElementById('cancelResetPassword')?.addEventListener('click', () => this.hideResetPasswordModal());
        document.getElementById('resetPasswordForm')?.addEventListener('submit', (e) => this.handleResetPassword(e));
    }

    setupPhotoUpload(mode) {
        const fileInput = document.getElementById(`${mode}PhotoInput`) || document.getElementById(`${mode}PhotoFile`);
        const list = document.getElementById(`${mode}PhotoPreviewList`);
        const selectBtn = document.getElementById(`${mode}SelectPhotoBtn`);

        const clearList = () => { if (list) list.innerHTML = ''; };

        const renderThumb = (src) => {
            if (!list) return;
            // Single-photo logic: clear then add one thumb
            clearList();
            const wrapper = document.createElement('div');
            wrapper.className = 'relative w-12 h-12 rounded overflow-hidden border border-gray-300';
            wrapper.innerHTML = `
                <img src="${src}" alt="Foto" class="w-full h-full object-cover">
                <button type="button" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center" title="Hapus" aria-label="Hapus">
                    <i class="fas fa-times text-[10px]"></i>
                </button>
            `;
            const delBtn = wrapper.querySelector('button');
            delBtn?.addEventListener('click', () => {
                // Remove preview and clear input
                clearList();
                if (fileInput) fileInput.value = '';
            });
            list.appendChild(wrapper);
        };

        // File input change
        fileInput?.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const MAX = 50 * 1024; // 50KB tighter limit (requested)
                if (file.size > MAX) {
                    this.showError('Ukuran foto maksimal 50KB');
                    e.target.value = '';
                    return;
                }
                const allowed = ['image/jpeg','image/png','image/webp'];
                if (!allowed.includes(file.type)) {
                    this.showError('Format foto harus JPG, PNG, atau WEBP');
                    e.target.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = (ev) => {
                    renderThumb(ev.target.result);
                };
                reader.readAsDataURL(file);
                // Selecting a new file cancels pending remove flag in edit mode
                if (mode === 'edit') {
                    this.editRemovePhoto = false;
                }
            } else {
                clearList();
            }
        });

        // Select button
        selectBtn?.addEventListener('click', () => fileInput?.click());

        // Button that triggers file input (for Add modal trigger)
        const triggerBtn = document.querySelector(`[data-target="${mode}PhotoFile"]`);
        triggerBtn?.addEventListener('click', () => fileInput?.click());
    }

    setupPasswordToggle(mode) {
        // Password toggle
        const passwordBtn = document.querySelector(`[data-action="toggle${mode.charAt(0).toUpperCase() + mode.slice(1)}Password"]`);
        passwordBtn?.addEventListener('click', () => {
            const input = document.getElementById(`${mode}Password`);
            const icon = document.getElementById(`${mode}PasswordIcon`);

            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash text-gray-400 hover:text-gray-600';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye text-gray-400 hover:text-gray-600';
            }
        });

        // Confirm password toggle
        const confirmBtn = document.querySelector(`[data-action="toggle${mode.charAt(0).toUpperCase() + mode.slice(1)}ConfirmPassword"]`);
        confirmBtn?.addEventListener('click', () => {
            const input = document.getElementById(`${mode}ConfirmPassword`);
            const icon = document.getElementById(`${mode}ConfirmPasswordIcon`);

            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash text-gray-400 hover:text-gray-600';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye text-gray-400 hover:text-gray-600';
            }
        });

        // Reset password toggle
        const resetBtn = document.querySelector('[data-action="toggleResetPassword"]');
        resetBtn?.addEventListener('click', () => {
            const input = document.getElementById('resetNewPassword');
            const icon = document.getElementById('resetPasswordIcon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash text-gray-400 hover:text-gray-600';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye text-gray-400 hover:text-gray-600';
            }
        });
    }

    setupFormValidation() {
        // Password strength checking
        document.getElementById('addPassword')?.addEventListener('input', (e) => {
            this.checkPasswordStrength(e.target.value, 'add');
        });

        // Password confirmation matching
        document.getElementById('addConfirmPassword')?.addEventListener('input', (e) => {
            this.checkPasswordMatch('add');
        });

        document.getElementById('editConfirmPassword')?.addEventListener('input', (e) => {
            this.checkPasswordMatch('edit');
        });
    }

    checkPasswordStrength(password, mode) {
        const strengthBar = document.getElementById(`${mode}PasswordStrengthBar`);
        const strengthText = document.getElementById(`${mode}PasswordStrengthText`);

        if (!strengthBar || !strengthText) return;

        let strength = 0;
        let strengthLabel = 'Lemah';
        let strengthColor = 'bg-red-500';

        if (password.length >= 8) strength += 1;
        if (/[a-z]/.test(password)) strength += 1;
        if (/[A-Z]/.test(password)) strength += 1;
        if (/[0-9]/.test(password)) strength += 1;
        if (/[^A-Za-z0-9]/.test(password)) strength += 1;

        switch (strength) {
            case 0:
            case 1:
                strengthLabel = 'Sangat Lemah';
                strengthColor = 'bg-red-500';
                break;
            case 2:
                strengthLabel = 'Lemah';
                strengthColor = 'bg-orange-500';
                break;
            case 3:
                strengthLabel = 'Sedang';
                strengthColor = 'bg-yellow-500';
                break;
            case 4:
                strengthLabel = 'Kuat';
                strengthColor = 'bg-blue-500';
                break;
            case 5:
                strengthLabel = 'Sangat Kuat';
                strengthColor = 'bg-green-500';
                break;
        }

        strengthBar.className = `h-2 rounded-full transition-all duration-300 ${strengthColor}`;
        strengthBar.style.width = `${(strength / 5) * 100}%`;
        strengthText.textContent = strengthLabel;
    }

    checkPasswordMatch(mode) {
        const password = document.getElementById(`${mode}Password`)?.value;
        const confirmPassword = document.getElementById(`${mode}ConfirmPassword`)?.value;
        const messageElement = document.getElementById(`${mode}PasswordMatchMessage`);

        if (!messageElement) return;

        if (confirmPassword === '') {
            messageElement.textContent = '';
            return;
        }

        if (password === confirmPassword) {
            messageElement.textContent = '✓ Password cocok';
            messageElement.className = 'mt-1 text-sm text-green-600';
        } else {
            messageElement.textContent = '✗ Password tidak cocok';
            messageElement.className = 'mt-1 text-sm text-red-600';
        }
    }

    generateSecretKey() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        let result = '';
        for (let i = 0; i < 32; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }

    generateRecoveryCodes() {
        const codes = [];
        for (let i = 0; i < 8; i++) {
            // Generate 8-digit numeric recovery code (same as PHP version)
            const code = Math.floor(Math.random() * 100000000).toString().padStart(8, '0');
            codes.push(code);
        }
        return codes;
    }

    // Modal Functions
    showAddUserModal() {
        document.getElementById('addUserModal')?.classList.remove('hidden');
        this.resetAddUserForm();
    }

    hideAddUserModal() {
        document.getElementById('addUserModal')?.classList.add('hidden');
    }

    showEditUserModal() {
        document.getElementById('editUserModal')?.classList.remove('hidden');
    }

    hideEditUserModal() {
        document.getElementById('editUserModal')?.classList.add('hidden');
    }

    showViewUserModal() {
        document.getElementById('viewUserModal')?.classList.remove('hidden');
    }

    hideViewUserModal() {
        document.getElementById('viewUserModal')?.classList.add('hidden');
    }

    showDeactivationModal() {
        document.getElementById('deactivationModal')?.classList.remove('hidden');
    }

    hideDeactivationModal() {
        document.getElementById('deactivationModal')?.classList.add('hidden');
    }

    showResetPasswordModal() {
        document.getElementById('resetPasswordModal')?.classList.remove('hidden');
    }

    hideResetPasswordModal() {
        document.getElementById('resetPasswordModal')?.classList.add('hidden');
    }

    resetAddUserForm() {
        // Reset form
        const form = document.getElementById('addUserForm');
        if (form) form.reset();

        // Reset photo preview list
        const photoList = document.getElementById('addPhotoPreviewList');
        if (photoList) {
            photoList.innerHTML = '';
        }

        // Hide 2FA setup
        const twoFASetup = document.getElementById('add2FASetup');
        if (twoFASetup) {
            twoFASetup.classList.add('hidden');
        }

        // Clear password message
        const passwordMessage = document.getElementById('addPasswordMatchMessage');
        if (passwordMessage) {
            passwordMessage.textContent = '';
            passwordMessage.style = null; // Reset style safely
        }

        // Clear address field
        const addressField = document.getElementById('addAddress');
        if (addressField) {
            addressField.value = '';
        }

        // Clear any error states
        const inputs = document.querySelectorAll('#addUserForm input, #addUserForm select, #addUserForm textarea');
        inputs.forEach(input => {
            if (input) {
                input.classList.remove('border-red-500', 'border-green-500');
            }
        });

        // Reset password strength indicator if exists
        const strengthBar = document.getElementById('addPasswordStrength');
        if (strengthBar) {
            strengthBar.style.width = '0%';
        }
    }

    // Action Functions
    viewUser(userId) {
        const user = this.currentUsers.find(u => u.id === userId);
        if (!user) return;

        // Prepare safely escaped values
        const safeName = this.escapeHTML(user.full_name || '');
        const safeEmail = this.escapeHTML(user.email || '');
        const safePhone = this.escapeHTML(user.phone || '');
        const safeAddress = this.escapeHTML(user.address || '');
        const safeStatusLabel = this.escapeHTML(this.getStatusLabel(user.status));

        const content = document.getElementById('viewUserContent');
        content.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Photo Profile -->
                <div class="col-span-2 flex justify-center">
                    <div class="w-24 h-24 rounded-full overflow-hidden border-4 border-gray-200">
                        ${user.photo_profile
                            ? `<img src="${this.BASE}api/pengguna/profile-photo.php?f=${encodeURIComponent(user.photo_profile)}"
                                   alt="${safeName}"
                                   class="w-full h-full object-cover"
                                   referrerpolicy="no-referrer"
                                   loading="lazy"
                                   decoding="async"
                                   onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\\'w-full h-full bg-gray-200 flex items-center justify-center\\'><i class=\\'fas fa-user text-gray-400 text-2xl\\'></i></div>'; console.warn('Photo not found in view: ${user.photo_profile}');">`
                            : '<div class="w-full h-full bg-gray-200 flex items-center justify-center"><i class="fas fa-user text-gray-400 text-2xl"></i></div>'
                        }
                    </div>
                </div>

                <!-- Basic Info -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                    <p class="mt-1 text-sm text-gray-900">${safeName}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <p class="mt-1 text-sm text-gray-900">${safeEmail}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">No. WhatsApp</label>
                    <p class="mt-1 text-sm text-gray-900">${safePhone}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Role</label>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.getRoleBadgeClass(user.role)}">
                        ${this.getRoleLabel(user.role)}
                    </span>
                </div>

                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Alamat</label>
                    <p class="mt-1 text-sm text-gray-900">${safeAddress}</p>
                </div>

                <!-- Status & Security -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.getStatusBadgeClass(user.status)}">
                        ${safeStatusLabel}
                    </span>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">2FA Status</label>
                    <div class="flex items-center mt-1">
                        ${user.two_fa_enabled
                            ? '<i class="fas fa-shield-alt text-green-600 mr-2"></i><span class="text-sm text-green-600">Aktif</span>'
                            : '<i class="fas fa-shield text-gray-400 mr-2"></i><span class="text-sm text-gray-500">Tidak Aktif</span>'
                        }
                    </div>
                </div>

                <!-- Timestamps -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tanggal Dibuat</label>
                    <p class="mt-1 text-sm text-gray-900">${this.formatDateTime(user.created_at)}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Login Terakhir</label>
                    <p class="mt-1 text-sm text-gray-900">${user.last_login ? this.formatDateTime(user.last_login) : 'Belum pernah login'}</p>
                </div>

                ${user.status === 'inactive' && user.deactivated_at ? `
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Tanggal Dinonaktifkan</label>
                    <p class="mt-1 text-sm text-gray-900">${this.formatDateTime(user.deactivated_at)}</p>
                </div>

                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Alasan Penonaktifan</label>
                    <p class="mt-1 text-sm text-gray-900 break-words">${safeDeactReason}</p>
                </div>
                ` : ''}
            </div>
        `;

        this.showViewUserModal();
    }

    editUser(userId) {
        const user = this.currentUsers.find(u => u.id === userId);
        if (!user) return;

        // Fill form
        document.getElementById('editUserId').value = user.id;
        document.getElementById('editFullName').value = user.full_name;
        document.getElementById('editEmail').value = user.email;
        document.getElementById('editPhone').value = user.phone;
        document.getElementById('editAddress').value = user.address;
        document.getElementById('editRole').value = user.role;
        document.getElementById('editStatus').value = user.status;

        // Set photo into unified list
        const editList = document.getElementById('editPhotoPreviewList');
        if (editList) {
            editList.innerHTML = '';
            if (user.photo_profile) {
                const src = `${this.BASE}api/pengguna/profile-photo.php?f=${encodeURIComponent(user.photo_profile)}`;
                const wrapper = document.createElement('div');
                wrapper.className = 'relative w-12 h-12 rounded overflow-hidden border border-gray-300';
                wrapper.innerHTML = `
                    <img src="${src}" alt="${user.full_name}" class="w-full h-full object-cover">
                    <button type="button" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center" title="Hapus" aria-label="Hapus">
                        <i class="fas fa-times text-[10px]"></i>
                    </button>
                `;
                const delBtn = wrapper.querySelector('button');
                const fileInput = document.getElementById('editPhotoInput');
                // Reset remove flag at modal open
                this.editRemovePhoto = false;
                delBtn?.addEventListener('click', () => {
                    // Mark to remove existing photo on save without closing modal
                    editList.innerHTML = '';
                    if (fileInput) fileInput.value = '';
                    this.editRemovePhoto = true;
                });
                editList.appendChild(wrapper);
            }
        }

        // Set 2FA dengan logic yang benar
        const twoFAToggle = document.getElementById('editTwoFA');
        const currentTwoFA = document.getElementById('editCurrentTwoFA');
        const setup2FA = document.getElementById('edit2FASetup');

        twoFAToggle.checked = user.two_fa_enabled;

        // Store original 2FA status untuk toggle logic
        twoFAToggle.dataset.originalEnabled = user.two_fa_enabled ? 'true' : 'false';
        twoFAToggle.dataset.hasExistingSecret = (user.two_fa_secret && user.two_fa_secret.length > 0) ? 'true' : 'false';

        // Debug log
        console.log('🔍 Edit Modal 2FA Setup:', {
            userId: user.id,
            userName: user.full_name,
            twoFaEnabled: user.two_fa_enabled,
            hasSecret: user.two_fa_secret ? 'YES' : 'NO',
            secretLength: user.two_fa_secret ? user.two_fa_secret.length : 0,
            datasetHasSecret: twoFAToggle.dataset.hasExistingSecret
        });

        if (user.two_fa_enabled) {
            // 2FA is currently enabled
            currentTwoFA?.classList.remove('hidden');
            setup2FA?.classList.add('hidden');
            document.getElementById('editTwoFADate').textContent = 'Setup on ' + this.formatDateTime(user.created_at);
        } else if (user.two_fa_secret && user.two_fa_secret.length > 0) {
            // 2FA is disabled but user has secret key (show current with reset option)
            currentTwoFA?.classList.remove('hidden');
            setup2FA?.classList.add('hidden');
            document.getElementById('editTwoFADate').textContent = 'Disabled (Setup on ' + this.formatDateTime(user.created_at) + ')';
        } else {
            // No 2FA setup at all
            currentTwoFA?.classList.add('hidden');
            setup2FA?.classList.add('hidden');
        }

        // Clear password field to prevent auto-fill issues
        document.getElementById('editPassword').value = '';

        this.showEditUserModal();
    }

    async deleteUser(userId, userName) {
        // Confirm deletion
        const result = await Swal.fire({
            title: 'Konfirmasi Hapus',
            text: `Apakah Anda yakin ingin menghapus pengguna "${userName}"? Tindakan ini tidak dapat dibatalkan.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#6B7280',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        });

        if (!result.isConfirmed) {
            return;
        }

        try {
            this.showLoading('Menghapus pengguna...');

            // Make API call to delete user
            const response = await fetch(`${this.BASE}api/pengguna/${userId}/`, {
                method: 'DELETE'
            });

            const apiResult = await response.json();

            if (apiResult.success) {
                // Reload users to get updated data from server
                await this.loadUsers();

                this.hideLoading();
                this.showSuccess('Pengguna berhasil dihapus');
            } else {
                throw new Error(apiResult.message || 'Gagal menghapus pengguna');
            }

        } catch (error) {
            this.error('Error deleting user:', error);
            this.hideLoading();
            this.showError('Terjadi kesalahan saat menghapus pengguna: ' + error.message);
        }
    }

    toggleUserStatus(userId) {
        const user = this.currentUsers.find(u => u.id === userId);
        if (!user) return;

        if (user.status === 'active') {
            // Show deactivation modal
            document.getElementById('deactivationUserId').value = userId;
            this.showDeactivationModal();
        } else {
            // Activate user directly
            this.activateUser(userId);
        }
    }

    activateUser(userId) {
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Apakah Anda yakin ingin mengaktifkan pengguna ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10B981',
            cancelButtonColor: '#6B7280',
            confirmButtonText: 'Ya, Aktifkan',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Update user status
                const userIndex = this.currentUsers.findIndex(u => u.id === userId);
                if (userIndex !== -1) {
                    this.currentUsers[userIndex].status = 'active';
                    this.currentUsers[userIndex].deactivated_at = null;
                    this.currentUsers[userIndex].deactivation_reason = null;

                    this.applyFilters();
                    this.showSuccess('Pengguna berhasil diaktifkan');
                }
            }
        });
    }

    // Event Handlers
    async handleAddUser(event) {
        event.preventDefault();

        try {
            // Validate form
            if (!this.validateAddUserForm()) {
                return;
            }

            this.showLoading('Menambahkan pengguna...');

            // Create FormData to include photo file
            const formData = new FormData();

            // Add basic user data
            formData.append('nama_lengkap', this.sanitizeInput(document.getElementById('addFullName').value));
            formData.append('email', this.sanitizeInput(document.getElementById('addEmail').value));
            formData.append('nomor_whatsapp', this.sanitizeInput(document.getElementById('addPhone').value));
            formData.append('alamat', this.sanitizeInput(document.getElementById('addAddress').value));
            formData.append('password', document.getElementById('addPassword').value);
            formData.append('role', document.getElementById('addRole').value);
            formData.append('status', document.getElementById('addStatus').value || 'aktif');
            // Remove deprecated status_authenticator - using google_2fa_enabled instead
            // formData.append('status_authenticator', document.getElementById('addTwoFA').checked ? 1 : 0);

            // Add photo file if selected
            const photoFile = document.getElementById('addPhotoFile').files[0];
            if (photoFile) {
                formData.append('foto_profil', photoFile);
            }

            // Add 2FA data if enabled
            if (document.getElementById('addTwoFA').checked && this.temp2FAData) {
                const verificationCode = document.getElementById('addVerificationCode').value;

                if (!verificationCode || verificationCode.length !== 6) {
                    throw new Error('Kode verifikasi 2FA harus 6 digit');
                }

                formData.append('google_2fa_secret', this.temp2FAData.secret);
                formData.append('verification_code', verificationCode);
                formData.append('recovery_codes', JSON.stringify(this.temp2FAData.recovery_codes));
            }

            // Make API call to create user with FormData (not JSON)
            // Append CSRF token if available
            const csrfAdd = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
            if (csrfAdd && !formData.has('csrf_token')) formData.append('csrf_token', csrfAdd);
            const response = await fetch(`${this.BASE}api/pengguna/`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: csrfAdd ? { 'X-CSRF-Token': csrfAdd } : {},
                body: formData // Don't set Content-Type header for FormData
            });

            const result = await response.json();

            if (result.success) {
                // Reload users to get updated data from server
                await this.loadUsers();

                this.hideLoading();
                this.hideAddUserModal();
                this.showSuccess('Pengguna berhasil ditambahkan');

                // Reset form
                this.resetAddUserForm();
            } else {
                throw new Error(result.message || 'Gagal menambahkan pengguna');
            }

        } catch (error) {
            this.error('Error adding user:', error);
            this.hideLoading();
            this.showError('Gagal menambahkan pengguna');
        }
    }

    async handleEditUser(event) {
        event.preventDefault();

        try {
            const userId = parseInt(document.getElementById('editUserId').value);

            if (!this.validateEditUserForm()) {
                return;
            }

            this.showLoading('Memperbarui pengguna...');

            // Create FormData for photo upload support
            const formData = new FormData();

            // Always include basic required data even if unchanged
            formData.append('nama_lengkap', this.sanitizeInput(document.getElementById('editFullName').value));
            formData.append('email', this.sanitizeInput(document.getElementById('editEmail').value));
            formData.append('nomor_whatsapp', this.sanitizeInput(document.getElementById('editPhone').value));
            formData.append('alamat', this.sanitizeInput(document.getElementById('editAddress').value));
            formData.append('role', document.getElementById('editRole').value);
            formData.append('status', document.getElementById('editStatus').value);
            // Remove deprecated status_authenticator - using google_2fa_enabled instead
            // formData.append('status_authenticator', document.getElementById('editTwoFA').checked ? 1 : 0);

            // Add password only if provided
            const password = document.getElementById('editPassword')?.value;
            if (password && password.trim() !== '') {
                formData.append('password', password.trim());
            }

            // Add photo file if selected
            const photoFile = document.getElementById('editPhotoInput').files[0];
            if (photoFile) {
                formData.append('foto_profil', photoFile);
            }
            // If user removed existing photo and did not select a new one, send remove flag
            if (!photoFile && this.editRemovePhoto) {
                formData.append('remove_photo', '1');
            }

            // Handle 2FA data
            const twoFACheckbox = document.getElementById('editTwoFA');
            const originalEnabled = (twoFACheckbox.dataset.originalEnabled === 'true');
            // Fallback: jika originalEnabled true, anggap secret sudah ada di server
            const hasExistingSecret = (twoFACheckbox.dataset.hasExistingSecret === 'true') || originalEnabled;

            console.log('🔍 Form Submit 2FA Check:', {
                checked: twoFACheckbox.checked,
                originalEnabled,
                hasExistingSecret,
                hasTempData: !!this.temp2FAData
            });

            // Jika tidak ada perubahan pada toggle 2FA dan tidak ada data setup baru, jangan kirim field 2FA sama sekali
            if ((twoFACheckbox.checked === originalEnabled) && !this.temp2FAData) {
                console.log('⏭️ 2FA unchanged; skipping 2FA fields');
            } else if (twoFACheckbox.checked) {
                // 2FA ingin diaktifkan
                if (this.temp2FAData) {
                    // Gunakan setup baru
                    console.log('🆕 Using new 2FA setup');
                    formData.append('google_2fa_secret', this.temp2FAData.secret);
                    formData.append('google_2fa_enabled', '1');
                    formData.append('recovery_codes', JSON.stringify(this.temp2FAData.recovery_codes));

                    // Get verification code
                    const verificationCode = document.getElementById('editVerificationCode')?.value;
                    if (verificationCode) {
                        formData.append('verification_code', verificationCode);
                    }
                } else if (hasExistingSecret) {
                    // Secret sudah ada di server, cukup aktifkan
                    console.log('✅ Enabling existing 2FA setup');
                    formData.append('google_2fa_enabled', '1');
                } else {
                    // Tidak ada temp data maupun secret, jangan paksa; biarkan server abaikan
                    console.log('ℹ️ 2FA checked without setup data; skipping to avoid warnings');
                }
            } else {
                // 2FA ingin dinonaktifkan
                console.log('❌ Disabling 2FA');
                formData.append('google_2fa_enabled', '0');
                // Secret & recovery codes tidak dihapus di sini; server hanya disable
            }

            // Use POST with _method override for better FormData support
            formData.append('_method', 'PUT');

            // Make API call to update user with FormData
            const csrfEdit = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
            if (csrfEdit && !formData.has('csrf_token')) formData.append('csrf_token', csrfEdit);
            const response = await fetch(`${this.BASE}api/pengguna/${userId}/`, {
                method: 'POST', // Use POST with _method override
                credentials: 'same-origin',
                headers: csrfEdit ? { 'X-CSRF-Token': csrfEdit } : {},
                body: formData // Don't set Content-Type for FormData
            });

            const result = await response.json();

            if (result.success) {
                // Reload users to get updated data from server
                await this.loadUsers();

                this.hideLoading();
                this.hideEditUserModal();
                this.showSuccess('Pengguna berhasil diperbarui');
            } else {
                throw new Error(result.message || 'Gagal memperbarui pengguna');
            }

        } catch (error) {
            this.error('Error editing user:', error);
            this.hideLoading();
            this.showError('Gagal memperbarui pengguna');
        }
    }

    async handleDeactivation(event) {
        event.preventDefault();

        try {
            const userId = parseInt(document.getElementById('deactivationUserId').value);
            const reason = document.getElementById('deactivationReason').value;

            this.showLoading('Menonaktifkan pengguna...');

            // Simulate API call
            await new Promise(resolve => setTimeout(resolve, 1000));

            const userIndex = this.currentUsers.findIndex(u => u.id === userId);
            if (userIndex !== -1) {
                this.currentUsers[userIndex].status = 'inactive';
                this.currentUsers[userIndex].deactivated_at = new Date().toISOString();
                this.currentUsers[userIndex].deactivation_reason = reason;

                this.applyFilters();
            }

            this.hideLoading();
            this.hideDeactivationModal();
            this.showSuccess('Pengguna berhasil dinonaktifkan');

        } catch (error) {
            this.error('Error deactivating user:', error);
            this.hideLoading();
            this.showError('Gagal menonaktifkan pengguna');
        }
    }

    async handleResetPassword(event) {
        event.preventDefault();

        try {
            const userId = parseInt(document.getElementById('resetPasswordUserId').value);
            const newPassword = document.getElementById('resetNewPassword').value;
            const confirmPassword = document.getElementById('resetConfirmPassword').value;

            // Basic validation
            if (!userId || Number.isNaN(userId)) {
                this.showError('User tidak valid');
                return;
            }
            if (!newPassword || newPassword.length < 6) {
                this.showError('Password minimal 6 karakter');
                return;
            }
            if (newPassword !== confirmPassword) {
                this.showError('Konfirmasi password tidak sama');
                return;
            }

            this.showLoading('Reset password...');

            // Call backend to update password field via PenggunaController::update
            const formData = new FormData();
            formData.append('password', newPassword);
            // Attach CSRF token (header + body)
            const csrf = (this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || window.CSRF_TOKEN || ''));
            if (csrf) formData.append('csrf_token', csrf);

            const fetchOpts = { method: 'POST', body: formData };
            if (csrf) {
                fetchOpts.headers = { 'X-CSRF-Token': csrf };
                fetchOpts.credentials = 'same-origin';
            }
            const response = await fetch(`${this.BASE}api/pengguna/${userId}/`, fetchOpts);

            const result = await response.json().catch(() => ({ success: false, message: 'Respons server tidak valid' }));

            this.hideLoading();

            if (response.ok && result?.success) {
                this.hideResetPasswordModal();
                this.showSuccess('Password berhasil diubah');
                // Optional: refresh users list to update updated_at
                try { await this.loadUsers(); } catch (_) {}
            } else {
                const msg = result?.message || `Gagal reset password (HTTP ${response.status})`;
                this.showError(msg);
            }

        } catch (error) {
            this.error('Error resetting password:', error);
            this.hideLoading();
            this.showError('Gagal reset password');
        }
    }

    validateAddUserForm() {
        const password = document.getElementById('addPassword').value;
        const confirmPassword = document.getElementById('addConfirmPassword').value;

        if (password !== confirmPassword) {
            this.showError('Password tidak cocok');
            return false;
        }

        if (password.length < 8) {
            this.showError('Password minimal 8 karakter');
            return false;
        }

        const twoFA = document.getElementById('addTwoFA').checked;
        const verificationCode = document.getElementById('addVerificationCode').value;

        if (twoFA && !verificationCode) {
            this.showError('Kode verifikasi 2FA wajib diisi');
            return false;
        }

        return true;
    }

    validateEditUserForm() {
        const password = document.getElementById('editPassword')?.value || '';

        if (password && password.length < 8) {
            this.showError('Password minimal 8 karakter');
            return false;
        }

        return true;
    }

    formatDateTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // ========================================
    // USER ACTIONS METHODS
    // ========================================

    async activateUser(userId, userName) {
        const result = await Swal.fire({
            title: 'Aktifkan User?',
            text: `Aktifkan user: ${userName}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Aktifkan',
            cancelButtonText: 'Batal'
        });

        if (result.isConfirmed) {
            try {
                await this.updateUserStatus(userId, 'aktif');
                Swal.fire('Berhasil!', `User ${userName} berhasil diaktifkan`, 'success');
                await this.forceReloadData();
            } catch (error) {
                this.error('Error activating user:', error);
                Swal.fire('Error!', 'Gagal mengaktifkan user', 'error');
            }
        }
    }

    async deactivateUser(userId, userName) {
        const result = await Swal.fire({
            title: 'Nonaktifkan User?',
            text: `Nonaktifkan user: ${userName}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Nonaktifkan',
            cancelButtonText: 'Batal'
        });

        if (result.isConfirmed) {
            try {
                await this.updateUserStatus(userId, 'nonaktif');
                Swal.fire('Berhasil!', `User ${userName} berhasil dinonaktifkan`, 'success');
                await this.forceReloadData();
            } catch (error) {
                this.error('Error deactivating user:', error);
                Swal.fire('Error!', 'Gagal menonaktifkan user', 'error');
            }
        }
    }

    async deleteUser(userId, userName) {
        const result = await Swal.fire({
            title: 'Hapus User?',
            text: `HAPUS user: ${userName}? Tindakan ini tidak dapat dibatalkan!`,
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        });

        if (result.isConfirmed) {
            try {
                const csrf = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
                const response = await fetch(`${this.BASE}api/pengguna/${userId}`, {
                    method: 'DELETE',
                    headers: csrf ? { 'X-CSRF-Token': csrf } : {}
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const result = await response.json();
                if (result.success) {
                    Swal.fire('Terhapus!', `User ${userName} berhasil dihapus`, 'success');
                    await this.forceReloadData();
                } else {
                    throw new Error(result.message || 'Gagal menghapus user');
                }
            } catch (error) {
                this.error('Error deleting user:', error);
                Swal.fire('Error!', 'Gagal menghapus user', 'error');
            }
        }
    }

    async updateUserStatus(userId, status) {
        const csrf = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
        const response = await fetch(`${this.BASE}api/pengguna/${userId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                ...(csrf ? { 'X-CSRF-Token': csrf } : {})
            },
            body: JSON.stringify({ status })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();
        if (!result.success) {
            throw new Error(result.message || 'Gagal mengupdate status user');
        }

        return result;
    }

    destroy() {
        // Close SSE connection
        if (this.sseConnection) {
            this.sseConnection.close();
        }

        // Clear stats interval if exists
        if (this.statsInterval) {
            clearInterval(this.statsInterval);
        }

        // Clear global assignment
        if (window.penggunaManager === this) {
            window.penggunaManager = null;
        }

        super.destroy();
    }

    // Fallback method jika BaseManager tidak tersedia
    async fallbackRequest(url, options = {}) {
        try {
            const response = await fetch(url, options);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const contentType = response.headers.get('content-type');
            let responseData;

            if (contentType && contentType.includes('application/json')) {
                responseData = await response.json();
            } else {
                // Handle HTML error response
                const textResponse = await response.text();
                console.error('❌ NON-JSON RESPONSE RECEIVED:');
                console.error('📄 FULL RESPONSE:', textResponse);
                console.error('🔍 RESPONSE LENGTH:', textResponse.length);
                console.error('🔍 FIRST 500 CHARS:', textResponse.substring(0, 500));

                // STOP EXECUTION HERE - Don't throw error, let's see the actual response
                alert(`API ERROR RESPONSE:\n\n${textResponse.substring(0, 1000)}`);

                return { success: false, message: 'API returned HTML error', debug: textResponse };
            }

            return responseData;
        } catch (error) {
            console.error('Fallback request failed:', error);
            throw error;
        }
    }

    // ==================== 2FA METHODS ====================

    async generate2FASetup(mode) {
        try {
            this.log('🔐 Generating 2FA setup for mode:', mode);

            let response;

            // Get user data from form inputs - ambil nama yang sedang diisi user berdasarkan mode
            let userNameInput, userEmailInput, userName, userEmail;

            if (mode === 'edit') {
                userNameInput = document.getElementById('editFullName');
                userEmailInput = document.getElementById('editEmail');
                userName = userNameInput?.value?.trim() || 'Pengguna';
                userEmail = userEmailInput?.value?.trim() || 'user@bmtbinaummah.com';
            } else {
                userNameInput = document.getElementById('addFullName');
                userEmailInput = document.getElementById('addEmail');
                userName = userNameInput?.value?.trim() || 'Pengguna Baru';
                userEmail = userEmailInput?.value?.trim() || 'user@bmtbinaummah.com';
            }

            this.log('📝 Using form data for 2FA:', { userName, userEmail });

            // Try makeRequest method (should now be available)
            if (typeof this.makeRequest === 'function') {
                this.log('✅ Using makeRequest method');
                this.showLoading('Menyiapkan 2FA...');

                // POST /api/2fa (API endpoint yang sudah ada) - generate setup data
                const csrf = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
                response = await this.makeRequest(`${this.BASE}api/2fa/generate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify({
                        user_name: userName,
                        user_email: userEmail
                    })
                });

                this.hideLoading();
            } else {
                this.warn('makeRequest not available, using fallback');

                // Use proper 2FA API endpoint
        const csrf2 = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
        response = await fetch(`${this.BASE}api/2fa/generate`, {
                    method: 'POST',
                    headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrf2
                    },
                    body: JSON.stringify({
                        user_name: userName,
                        user_email: userEmail
                    })
                });

                console.log('🔍 2FA API Response:', {
                    status: response.status,
                    contentType: response.headers.get('content-type'),
                    url: response.url,
                    ok: response.ok,
                    statusText: response.statusText
                });

                if (!response.ok) {
                    const responseText = await response.text();
                    console.error('❌ 2FA API Error Response:', responseText);
                    throw new Error(`HTTP error! status: ${response.status}. Response: ${responseText.substring(0, 200)}`);
                }

                // Get response text first to see what we actually received
                const responseText = await response.text();
                console.log('📄 Raw Response Text:', responseText.substring(0, 500));
                console.log('� Response Length:', responseText.length);

                // Check if response starts with HTML tags (PHP error)
                if (responseText.trim().startsWith('<') || responseText.includes('<br')) {
                    console.error('❌ PHP Error Detected:', responseText.substring(0, 1000));
                    throw new Error('2FA API returned PHP error instead of JSON');
                }

                // Try to parse as JSON
                let responseData;
                try {
                    responseData = JSON.parse(responseText);
                    console.log('✅ Successfully parsed JSON:', responseData);
                } catch (parseError) {
                    console.error('❌ JSON Parse Error:', parseError.message);
                    console.error('📄 Failed to parse:', responseText.substring(0, 200));
                    throw new Error('Invalid JSON response from 2FA API');
                }

                response = responseData;
            }

            console.log('🔍 2FA Response received:', response);
            console.log('🔍 Response data structure:', {
                success: response.success,
                hasData: !!response.data,
                dataKeys: response.data ? Object.keys(response.data) : 'no data',
                recoveryCodesType: response.data ? typeof response.data.recovery_codes : 'no recovery_codes',
                fullDataObject: response.data
            });

            if (!response.success) {
                throw new Error(response.message || 'Gagal generate 2FA setup');
            }

            const data = response.data;

            // Periksa apakah ini response dari get2FAStatus (wrong endpoint)
            if (data && ('enabled' in data) && !('secret' in data)) {
                throw new Error('API mengembalikan status 2FA, bukan setup data. Kemungkinan routing error.');
            }

            // Ensure we have required data
            if (!data || !data.secret) {
                throw new Error('Response tidak mengandung secret key yang diperlukan');
            }

            // Update UI dengan data dari OTPHP library
            document.getElementById(`${mode}SecretKey`).value = data.secret || '';

            // Show QR Code image dengan styling yang rapi dan fit dalam frame
            const qrContainer = document.getElementById(`${mode}QRCode`);
            if (data.qr_code_url) {
                qrContainer.innerHTML = `
                    <div class="flex justify-center items-center w-full h-full bg-white rounded-lg">
                        <img src="${data.qr_code_url}"
                             alt="QR Code 2FA"
                             class="w-full h-full object-contain rounded-lg"
                             style="max-width: 192px; max-height: 192px;"
                             onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\\'text-red-500 text-center text-sm\\'>QR Code gagal dimuat</div>'">
                    </div>`;
            } else {
                qrContainer.innerHTML = '<div class="text-red-500 text-center">QR Code URL tidak tersedia</div>';
            }

            // Show manual entry key (formatted)
            const manualKeyContainer = document.getElementById(`${mode}ManualKey`);
            if (manualKeyContainer) {
                manualKeyContainer.textContent = data.manual_entry_key || data.secret || 'Manual key tidak tersedia';
            }            // Show recovery codes dengan styling yang lebih menarik
            const codesContainer = document.getElementById(`${mode}RecoveryCodes`);
            if (data.recovery_codes && Array.isArray(data.recovery_codes)) {
                codesContainer.innerHTML = `
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <i class="fas fa-shield-alt text-yellow-600 mr-2"></i>
                            <span class="font-medium text-yellow-800">Recovery Codes</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mb-3">
                            ${data.recovery_codes.map((code, index) =>
                                `<div class="bg-white px-3 py-2 rounded border font-mono text-sm text-center">
                                    <span class="text-gray-500 text-xs">${index + 1}:</span>
                                    <span class="font-bold text-gray-800">${code}</span>
                                </div>`
                            ).join('')}
                        </div>
                        <p class="text-xs text-yellow-700">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            Simpan codes ini di tempat yang aman! Gunakan jika kehilangan akses Google Authenticator.
                        </p>
                    </div>`;
            } else {
                codesContainer.innerHTML = '<div class="text-red-500">Recovery codes tidak tersedia</div>';
                console.error('Recovery codes tidak ditemukan atau bukan array:', data);
            }

            // Show success message dengan instruksi
            if (data.instructions) {
                this.showSuccess(`✅ 2FA Setup berhasil di-generate!<br>
                📱 ${data.instructions.step1}<br>
                🔑 ${data.instructions.step2}<br>
                ✔️ ${data.instructions.step3}<br>
                💾 ${data.instructions.step4}`);
            }

            // Store untuk form submission
            this.temp2FAData = {
                secret: data.secret,
                recovery_codes: data.recovery_codes,
                qr_code_url: data.qr_code_url,
                manual_entry_key: data.manual_entry_key
            };

        } catch (error) {
            this.error('Error generating 2FA setup:', error);
            Swal.fire({
                title: 'Error',
                text: `Gagal generate 2FA: ${error.message}`,
                icon: 'error'
            });
        }
    }

    clear2FASetup(mode) {
        document.getElementById(`${mode}SecretKey`).value = '';
        document.getElementById(`${mode}QRCode`).innerHTML =
            '<i class="fas fa-qrcode text-4xl text-gray-400"></i>';
        document.getElementById(`${mode}RecoveryCodes`).innerHTML = '';
        document.getElementById(`${mode}VerificationCode`).value = '';
        this.temp2FAData = null;
    }

    async verify2FACode(secret, code) {
        try {
            let response;

            if (typeof this.makeRequest === 'function') {
                // POST /api/2fa/verify - Verify 2FA code (URL routing)
                const csrf3 = this.getCsrfToken ? this.getCsrfToken() : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
                response = await this.makeRequest(`${this.BASE}api/2fa/verify`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf3
                    },
                    body: JSON.stringify({
                        secret: secret,
                        code: code
                    })
                });
            } else {
                response = await this.fallbackRequest(`${this.BASE}api/2fa/verify`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        secret: secret,
                        code: code
                    })
                });
            }

            return response.success;
        } catch (error) {
            this.error('Error verifying 2FA code:', error);
            return false;
        }
    }

    setupCopyButton() {
        // Copy secret key functionality
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-action="copySecretKey"]')) {
                const mode = e.target.dataset.mode;
                const secretInput = document.getElementById(`${mode}SecretKey`);

                secretInput.select();
                document.execCommand('copy');

                // Visual feedback
                const originalIcon = e.target.innerHTML;
                e.target.innerHTML = '<i class="fas fa-check"></i>';
                setTimeout(() => {
                    e.target.innerHTML = originalIcon;
                }, 1000);
            }
        });
    }
}
