/**
 * 🎨 BMT BINA UMMAH UI COMPONENTS LIBRARY 🎨
 *
 * Reusable UI components untuk admin interface
 * dengan styling yang konsisten dan animations yang spectacular
 */

/**
 * Statistics Card Component
 */
class StatisticsCard {
    static create(config) {
        const {
            title,
            value,
            subtitle = '',
            icon,
            gradient = 'from-blue-500 to-blue-600',
            iconBg = 'bg-white bg-opacity-20',
            trend = null // { type: 'up'|'down', value: '12%', text: 'dari bulan lalu' }
        } = config;

        return `
            <div class="bg-gradient-to-br ${gradient} rounded-lg shadow-lg p-6 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-white bg-opacity-10 rounded-full -translate-y-4 translate-x-4"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 rounded-full ${iconBg} flex items-center justify-center">
                            <i class="${icon} text-xl"></i>
                        </div>
                    </div>
                    <p class="text-white text-opacity-80 text-sm font-medium mb-2">${title}</p>
                    <p class="text-2xl font-bold mb-2">${value}</p>
                    ${subtitle ? `<p class="text-white text-opacity-70 text-xs">${subtitle}</p>` : ''}
                    ${trend ? `
                        <p class="text-white text-opacity-80 text-xs mt-2">
                            <i class="fas fa-arrow-${trend.type === 'up' ? 'up' : 'down'} mr-1"></i>
                            ${trend.value} ${trend.text}
                        </p>
                    ` : ''}
                </div>
            </div>
        `;
    }
}

/**
 * Filter Section Component
 */
class FilterSection {
    static create(config) {
        const {
            searchPlaceholder = 'Cari...',
            filters = [],
            onClear = 'clearFilters()',
            extraControls = ''
        } = config;

        const filterInputs = filters.map(filter => {
            switch (filter.type) {
                case 'select':
                    return `
                        <div class="${filter.width || 'lg:w-40'}">
                            <select id="${filter.id}" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                                ${filter.options.map(option => `<option value="${option.value}">${option.label}</option>`).join('')}
                            </select>
                        </div>
                    `;
                case 'date':
                    return `
                        <div class="${filter.width || 'lg:w-40'}">
                            <input type="date" id="${filter.id}" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                        </div>
                    `;
                case 'number':
                    return `
                        <div class="${filter.width || 'lg:w-32'}">
                            <input type="number" id="${filter.id}" placeholder="${filter.placeholder || ''}" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                        </div>
                    `;
                case 'dateRange':
                    return `
                        <div class="flex flex-col sm:flex-row gap-3 lg:w-auto">
                            <div class="lg:w-40">
                                <input type="date" id="${filter.startId}" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                            </div>
                            <div class="lg:w-40">
                                <input type="date" id="${filter.endId}" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                            </div>
                        </div>
                    `;
                case 'amountRange':
                    return `
                        <div class="flex flex-col sm:flex-row gap-3 lg:w-auto">
                            <div class="lg:w-32">
                                <input type="number" id="${filter.minId}" placeholder="Min" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                            </div>
                            <div class="lg:w-32">
                                <input type="number" id="${filter.maxId}" placeholder="Max" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                            </div>
                        </div>
                    `;
                default:
                    return '';
            }
        }).join('');

        return `
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                    <!-- Search Input -->
                    <div class="flex-1">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                            <input type="text" id="searchInput" placeholder="${searchPlaceholder}" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                        </div>
                    </div>

                    <!-- Filter Controls -->
                    ${filterInputs}

                    <!-- Extra Controls -->
                    ${extraControls}

                    <!-- Clear Filters Button -->
                    <div class="lg:w-auto">
                        <button type="button" onclick="${onClear}" class="w-full lg:w-auto px-4 py-3 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-times mr-1"></i>
                            Reset
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
}

/**
 * Data Table Component
 */
class DataTable {
    static create(config) {
        const {
            title,
            subtitle = '',
            headers,
            tableId,
            rowRenderer = null,
            sortable = true,
            searchable = true
        } = config;

        const headerHTML = headers.map(header => `
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider ${header.sortable !== false && sortable ? 'cursor-pointer hover:bg-gray-100' : ''}" ${header.sortable !== false && sortable ? `data-sort="${header.key}"` : ''}>
                ${header.label}
                ${header.sortable !== false && sortable ? '<i class="fas fa-sort ml-1 text-gray-400"></i>' : ''}
            </th>
        `).join('');

        return `
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">${title}</h3>
                            ${subtitle ? `<p class="text-sm text-gray-600 mt-1">${subtitle}</p>` : ''}
                        </div>
                        <div class="flex items-center space-x-2 text-sm text-gray-600">
                            <span>Total: <span id="totalRecords" class="font-semibold">0</span> item</span>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                ${headerHTML}
                            </tr>
                        </thead>
                        <tbody id="${tableId}" class="bg-white divide-y divide-gray-200">
                            <!-- Data akan dimuat oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                ${PaginationComponent.create()}

                <!-- No Results Message -->
                <div id="no-results" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                    <div class="max-w-md mx-auto">
                        <i class="fas fa-search text-gray-400 text-4xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada data ditemukan</h3>
                        <p class="text-gray-500">Coba ubah filter pencarian atau kriteria lainnya.</p>
                    </div>
                </div>
            </div>
        `;
    }
}

/**
 * Pagination Component
 */
class PaginationComponent {
    static create() {
        return `
            <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center text-sm text-gray-700">
                        <span>Menampilkan</span>
                        <select id="itemsPerPage" class="mx-2 border border-gray-300 rounded px-2 py-1 text-sm">
                            <option value="10">10</option>
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span>dari <span id="totalItemsText">0</span> item</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button id="prevPage" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fas fa-chevron-left mr-1"></i>Previous
                        </button>
                        <div id="pageNumbers" class="flex items-center space-x-1">
                            <!-- Page numbers akan diisi oleh JavaScript -->
                        </div>
                        <button id="nextPage" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                            Next<i class="fas fa-chevron-right ml-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
}

/**
 * Modal Component
 */
class ModalComponent {
    static create(config) {
        const {
            id,
            title,
            size = 'max-w-2xl', // max-w-md, max-w-lg, max-w-xl, max-w-2xl, max-w-4xl, max-w-6xl
            buttons = [
                { label: 'Tutup', action: 'closeModal()', class: 'bg-gray-600 hover:bg-gray-700' }
            ]
        } = config;

        const buttonHTML = buttons.map(btn => `
            <button type="button" onclick="${btn.action}" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 ${btn.class} text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 sm:ml-3 sm:w-auto sm:text-sm">
                ${btn.label}
            </button>
        `).join('');

        return `
            <div id="${id}" class="fixed inset-0 z-50 hidden overflow-y-auto">
                <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

                    <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle ${size} sm:w-full">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <div class="flex items-start">
                                <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="${id}-title">
                                        ${title}
                                    </h3>
                                    <div id="${id}-content" class="mt-2">
                                        <!-- Content akan diisi oleh JavaScript -->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                            ${buttonHTML}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    static show(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    static hide(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    static setContent(modalId, content) {
        const contentEl = document.getElementById(`${modalId}-content`);
        if (contentEl) {
            contentEl.innerHTML = content;
        }
    }

    static setTitle(modalId, title) {
        const titleEl = document.getElementById(`${modalId}-title`);
        if (titleEl) {
            titleEl.textContent = title;
        }
    }
}

/**
 * Progress Bar Component
 */
class ProgressBar {
    static create(config) {
        const {
            id,
            percentage = 0,
            label = '',
            showPercentage = true,
            color = 'bg-green-500',
            height = 'h-3',
            animated = false,
            glow = false
        } = config;

        const animationClass = animated ? 'progress-bar-animated' : '';
        const glowClass = glow ? 'progress-glow' : '';

        return `
            <div class="w-full">
                ${label ? `<div class="flex justify-between text-sm font-medium text-gray-700 mb-2">
                    <span>${label}</span>
                    ${showPercentage ? `<span>${percentage}%</span>` : ''}
                </div>` : ''}
                <div class="w-full bg-gray-200 rounded-full ${height} overflow-hidden">
                    <div id="${id}" class="progress-bar ${color} ${height} rounded-full transition-all duration-1000 ease-out ${animationClass} ${glowClass}"
                         style="width: ${percentage}%"
                         data-percentage="${percentage}">
                    </div>
                </div>
            </div>
        `;
    }

    static update(id, percentage, animated = true) {
        const progressBar = document.getElementById(id);
        if (progressBar) {
            if (animated) {
                progressBar.style.transition = 'width 1s ease-out, box-shadow 0.5s ease';
            }
            progressBar.style.width = `${percentage}%`;
            progressBar.setAttribute('data-percentage', percentage);

            // Add glow effect for high percentages
            if (percentage > 75) {
                progressBar.classList.add('progress-glow');
            }
        }
    }
}

/**
 * Action Buttons Component
 */
class ActionButtons {
    static create(buttons) {
        return buttons.map(btn => {
            const {
                label,
                icon,
                action,
                color = 'bg-blue-500 hover:bg-blue-600',
                size = 'px-4 py-2'
            } = btn;

            return `
                <button onclick="${action}" class="${color} text-white ${size} rounded-lg transition-all duration-200 flex items-center">
                    ${icon ? `<i class="${icon} mr-2"></i>` : ''}${label}
                </button>
            `;
        }).join('');
    }
}

/**
 * Status Badge Component
 */
class StatusBadge {
    static create(status, text = null) {
        const statusStyles = {
            success: 'bg-green-100 text-green-800',
            pending: 'bg-yellow-100 text-yellow-800',
            failed: 'bg-red-100 text-red-800',
            active: 'bg-blue-100 text-blue-800',
            completed: 'bg-purple-100 text-purple-800',
            cancelled: 'bg-gray-100 text-gray-800'
        };

        const statusTexts = {
            success: 'Berhasil',
            pending: 'Pending',
            failed: 'Gagal',
            active: 'Aktif',
            completed: 'Selesai',
            cancelled: 'Dibatalkan'
        };

        const displayText = text || statusTexts[status] || status;
        const style = statusStyles[status] || statusStyles.pending;

        return `
            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full ${style}">
                ${displayText}
            </span>
        `;
    }
}

/**
 * Loading Spinner Component
 */
class LoadingSpinner {
    static create(config = {}) {
        const {
            size = 'w-8 h-8',
            color = 'text-blue-600',
            text = 'Loading...'
        } = config;

        return `
            <div class="flex items-center justify-center">
                <svg class="animate-spin ${size} ${color}" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                ${text ? `<span class="ml-2 text-gray-600">${text}</span>` : ''}
            </div>
        `;
    }

    static show(containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = this.create();
        }
    }
}

/**
 * Toast Notification (Simple version, base SSE Manager has comprehensive version)
 */
class Toast {
    static show(message, type = 'info', duration = 3000) {
        // Use base SSE manager notification if available
        if (window.BaseSSEManager) {
            const manager = new BaseSSEManager({ moduleName: 'Toast' });
            manager.queueNotification({
                title: message,
                type: type,
                duration: duration
            });
        } else {
            // Fallback simple toast
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 bg-blue-600 text-white px-4 py-3 rounded-lg shadow-lg transform translate-x-full transition-transform duration-300`;
            toast.textContent = message;

            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.remove('translate-x-full');
            }, 100);

            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => {
                    if (document.body.contains(toast)) {
                        document.body.removeChild(toast);
                    }
                }, 300);
            }, duration);
        }
    }
}

// Global CSS untuk components
if (!document.getElementById('ui-components-styles')) {
    const styles = document.createElement('style');
    styles.id = 'ui-components-styles';
    styles.textContent = `
        .progress-bar-animated {
            background-size: 20px 20px;
            background-image: linear-gradient(45deg, rgba(255, 255, 255, 0.2) 25%, transparent 25%, transparent 50%, rgba(255, 255, 255, 0.2) 50%, rgba(255, 255, 255, 0.2) 75%, transparent 75%, transparent);
            animation: progress-bar-stripes 1s linear infinite;
        }

        @keyframes progress-bar-stripes {
            0% { background-position: 0 0; }
            100% { background-position: 20px 0; }
        }

        .table-hover tbody tr:hover {
            background-color: #f9fafb;
        }

        .modal-enter {
            animation: modal-enter 0.3s ease-out;
        }

        @keyframes modal-enter {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .card-hover {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .gradient-text {
            background: linear-gradient(45deg, #3b82f6, #10b981);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    `;
    document.head.appendChild(styles);
}

// Export components
window.UIComponents = {
    StatisticsCard,
    FilterSection,
    DataTable,
    PaginationComponent,
    ModalComponent,
    ProgressBar,
    ActionButtons,
    StatusBadge,
    LoadingSpinner,
    Toast
};

console.log('🎨 UI Components Library loaded! Reusable components ready!');
