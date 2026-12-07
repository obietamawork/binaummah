/* Admin Private CSS - Embedded in Layout */
/* Tidak akan pernah terekspos sebagai file terpisah */

/* Swiper CSS - For media galleries (dipindah ke loader terpisah, jangan gunakan <link> di sini) */

/* Dashboard Specific Styles */
.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border-left: 4px solid #10b981;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px -5px rgba(0, 0, 0, 0.1);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
}

.stat-icon.bg-blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
.stat-icon.bg-green { background: linear-gradient(135deg, #10b981, #059669); }
.stat-icon.bg-purple { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
.stat-icon.bg-orange { background: linear-gradient(135deg, #f59e0b, #d97706); }

/* Enhanced Gradient Support - Complete Color Palette for Stats Cards */
.bg-gradient-to-br {
    background-image: var(--tw-gradient-to-br) !important;
}

/* Stats Card Universal Background Support */
.bg-gradient-to-br {
    background: linear-gradient(135deg, var(--tw-gradient-from), var(--tw-gradient-to)) !important;
}

/* Complete Gradient Color Support */
/* Blue Gradients */
.from-blue-500 {
    --tw-gradient-from: #3b82f6 !important;
    --tw-gradient-to: rgb(59 130 246 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-blue-600 {
    --tw-gradient-to: #2563eb !important;
}

/* Green Gradients */
.from-green-500 {
    --tw-gradient-from: #10b981 !important;
    --tw-gradient-to: rgb(16 185 129 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-green-600 {
    --tw-gradient-to: #059669 !important;
}

/* Purple Gradients */
.from-purple-500 {
    --tw-gradient-from: #8b5cf6 !important;
    --tw-gradient-to: rgb(139 92 246 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-purple-600 {
    --tw-gradient-to: #7c3aed !important;
}

/* Orange Gradients */
.from-orange-500 {
    --tw-gradient-from: #f97316 !important;
    --tw-gradient-to: rgb(249 115 22 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-orange-600 {
    --tw-gradient-to: #ea580c !important;
}

/* Indigo Gradients */
.from-indigo-500 {
    --tw-gradient-from: #6366f1 !important;
    --tw-gradient-to: rgb(99 102 241 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-indigo-600 {
    --tw-gradient-to: #4f46e5 !important;
}

/* Teal Gradients */
.from-teal-500 {
    --tw-gradient-from: #14b8a6 !important;
    --tw-gradient-to: rgb(20 184 166 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-teal-600 {
    --tw-gradient-to: #0d9488 !important;
}

/* Red Gradients */
.from-red-500 {
    --tw-gradient-from: #ef4444 !important;
    --tw-gradient-to: rgb(239 68 68 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-red-600 {
    --tw-gradient-to: #dc2626 !important;
}

/* Yellow Gradients */
.from-yellow-500 {
    --tw-gradient-from: #eab308 !important;
    --tw-gradient-to: rgb(234 179 8 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-yellow-600 {
    --tw-gradient-to: #ca8a04 !important;
}

/* Pink Gradients */
.from-pink-500 {
    --tw-gradient-from: #ec4899 !important;
    --tw-gradient-to: rgb(236 72 153 / 0) !important;
    --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
}
.to-pink-600 {
    --tw-gradient-to: #db2777 !important;
}

/* Comprehensive Fallback CSS Gradients - Garanteed to work */
/* Blue variations */
.bg-gradient-to-br.from-blue-500.to-blue-600,
[class*="bg-gradient-to-br"][class*="from-blue-500"][class*="to-blue-600"] {
    background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
}

/* Green variations */
.bg-gradient-to-br.from-green-500.to-green-600,
[class*="bg-gradient-to-br"][class*="from-green-500"][class*="to-green-600"] {
    background: linear-gradient(135deg, #10b981, #059669) !important;
}

/* Purple variations */
.bg-gradient-to-br.from-purple-500.to-purple-600,
[class*="bg-gradient-to-br"][class*="from-purple-500"][class*="to-purple-600"] {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed) !important;
}

/* Orange variations */
.bg-gradient-to-br.from-orange-500.to-orange-600,
[class*="bg-gradient-to-br"][class*="from-orange-500"][class*="to-orange-600"] {
    background: linear-gradient(135deg, #f97316, #ea580c) !important;
}

/* Indigo variations */
.bg-gradient-to-br.from-indigo-500.to-indigo-600,
[class*="bg-gradient-to-br"][class*="from-indigo-500"][class*="to-indigo-600"] {
    background: linear-gradient(135deg, #6366f1, #4f46e5) !important;
}

/* Teal variations */
.bg-gradient-to-br.from-teal-500.to-teal-600,
[class*="bg-gradient-to-br"][class*="from-teal-500"][class*="to-teal-600"] {
    background: linear-gradient(135deg, #14b8a6, #0d9488) !important;
}

/* Red variations */
.bg-gradient-to-br.from-red-500.to-red-600,
[class*="bg-gradient-to-br"][class*="from-red-500"][class*="to-red-600"] {
    background: linear-gradient(135deg, #ef4444, #dc2626) !important;
}

/* Yellow variations */
.bg-gradient-to-br.from-yellow-500.to-yellow-600,
[class*="bg-gradient-to-br"][class*="from-yellow-500"][class*="to-yellow-600"] {
    background: linear-gradient(135deg, #eab308, #ca8a04) !important;
}

/* Pink variations */
.bg-gradient-to-br.from-pink-500.to-pink-600,
[class*="bg-gradient-to-br"][class*="from-pink-500"][class*="to-pink-600"] {
    background: linear-gradient(135deg, #ec4899, #db2777) !important;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.stat-label {
    color: #6b7280;
    font-size: 0.875rem;
}

.stat-label {
    color: #6b7280;
    font-size: 0.875rem;
    margin-top: 0.5rem;
}

.stat-change {
    display: flex;
    align-items: center;
    margin-top: 0.5rem;
    font-size: 0.75rem;
}

.stat-change.positive { color: #059669; }
.stat-change.negative { color: #dc2626; }

/* Chart Containers */
.chart-wrapper {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    margin-bottom: 1.5rem;
}

.chart-header {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e5e7eb;
}

.chart-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: #1f2937;
}

.chart-controls {
    display: flex;
    gap: 0.5rem;
}

.chart-btn {
    padding: 0.5rem 1rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: white;
    color: #6b7280;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.chart-btn:hover {
    background: #f9fafb;
    border-color: #10b981;
    color: #10b981;
}

.chart-btn.active {
    background: #10b981;
    border-color: #10b981;
    color: white;
}

/* Data Tables */
.data-table-wrapper {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.data-table-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    background: #f9fafb;
}

.data-table-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.5rem;
}

.data-table-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.search-input {
    padding: 0.5rem 1rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    width: 250px;
    font-size: 0.875rem;
}

.search-input:focus {
    outline: none;
    border-color: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
}

.btn-primary {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #059669, #047857);
    transform: translateY(-1px);
}

.btn-secondary {
    background: white;
    color: #6b7280;
    padding: 0.5rem 1rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-secondary:hover {
    background: #f9fafb;
    border-color: #10b981;
    color: #10b981;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: #1f2937;
}

.modal-close {
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 4px;
    transition: all 0.2s ease;
}

.modal-close:hover {
    background: #f3f4f6;
    color: #374151;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

/* Form Styles */
.form-group {
    margin-bottom: 1rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #374151;
}

.form-input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.875rem;
    transition: all 0.2s ease;
}

.form-input:focus {
    outline: none;
    border-color: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
}

.form-textarea {
    resize: vertical;
    min-height: 80px;
}

.form-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.5em 1.5em;
    padding-right: 2.5rem;
}

/* Alert Styles */
.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.alert-success {
    background: #d1fae5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}

.alert-error {
    background: #fee2e2;
    border: 1px solid #fca5a5;
    color: #991b1b;
}

.alert-warning {
    background: #fef3c7;
    border: 1px solid #fcd34d;
    color: #92400e;
}

.alert-info {
    background: #dbeafe;
    border: 1px solid #93c5fd;
    color: #1e40af;
}

/* Progress Bars */
.progress {
    background: #e5e7eb;
    border-radius: 4px;
    overflow: hidden;
    height: 8px;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #059669);
    transition: width 0.3s ease;
}

/* Loading States */
.loading {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: #6b7280;
}

.loading-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid #e5e7eb;
    border-top: 2px solid #10b981;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Toast Notification Styles - Modern ES6+ Integration */
.toast-container {
    position: fixed;
    z-index: 9999;
    pointer-events: none;
}

.toast-container.toast-top-right {
    top: 12px;
    right: 12px;
}

.toast-container.toast-top-left {
    top: 12px;
    left: 12px;
}

.toast-container.toast-bottom-right {
    bottom: 12px;
    right: 12px;
}

.toast-container.toast-bottom-left {
    bottom: 12px;
    left: 12px;
}

.toast-container.toast-top-center {
    top: 12px;
    left: 50%;
    transform: translateX(-50%);
}

.toast-container.toast-bottom-center {
    bottom: 12px;
    left: 50%;
    transform: translateX(-50%);
}

.toast {
    pointer-events: auto;
    margin-bottom: 12px;
    opacity: 0;
    transform: translateX(100%);
    transition: all 300ms cubic-bezier(0.4, 0, 0.2, 1);
    max-width: 400px;
    min-width: 300px;
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(8px);
}

.toast-show {
    opacity: 1 !important;
    transform: translateX(0) !important;
}

.toast-hide {
    opacity: 0 !important;
    transform: translateX(100%) !important;
}

.toast:hover {
    transform: translateX(-4px);
    box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

/* Toast Types dengan Gradient BMT Theme */
.toast-success {
    background: linear-gradient(135deg, #10b981, #059669);
    border-left: 4px solid #047857;
    color: white;
}

.toast-error {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    border-left: 4px solid #b91c1c;
    color: white;
}

.toast-warning {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border-left: 4px solid #b45309;
    color: white;
}

.toast-info {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    border-left: 4px solid #1d4ed8;
    color: white;
}

.toast-donation {
    background: linear-gradient(135deg, #10b981, #059669);
    border-left: 4px solid #047857;
    color: white;
    animation: donationPulse 2s ease-in-out;
}

@keyframes donationPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.02); }
}

/* Toast Content */
.toast-content {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
}

.toast-icon {
    font-size: 20px;
    margin-top: 2px;
    flex-shrink: 0;
}

.toast-text {
    flex: 1;
    min-width: 0;
}

.toast-title {
    font-weight: 600;
    margin-bottom: 4px;
    font-size: 14px;
}

.toast-message {
    font-size: 13px;
    line-height: 1.4;
    opacity: 0.95;
}

.toast-action {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: white;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    margin-top: 8px;
    transition: background-color 150ms;
}

.toast-action:hover {
    background: rgba(255, 255, 255, 0.3);
}

.toast-dismiss {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 150ms;
}

.toast-dismiss:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* Toast Animations */
@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}

/* Enhanced Loading States untuk Modern JS */
.loading-modern {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: #6b7280;
}

.loading-dots {
    display: inline-flex;
    gap: 2px;
}

.loading-dots span {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: currentColor;
    animation: loadingDots 1.4s ease-in-out infinite both;
}

.loading-dots span:nth-child(1) { animation-delay: -0.32s; }
.loading-dots span:nth-child(2) { animation-delay: -0.16s; }

@keyframes loadingDots {
    0%, 80%, 100% {
        transform: scale(0);
        opacity: 0.5;
    }
    40% {
        transform: scale(1);
        opacity: 1;
    }
}

/* Pulse Animation untuk Stats Cards */
.stats-pulse {
    animation: statsPulse 0.6s ease-in-out;
}

@keyframes statsPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

/* Shimmer Loading untuk Modern Experience */
.shimmer {
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
}

@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}

/* Modern Focus States */
.focus-modern:focus {
    outline: 2px solid #10b981;
    outline-offset: 2px;
    border-radius: 4px;
}

/* Dark mode support untuk future enhancement */
@media (prefers-color-scheme: dark) {
    .toast {
        backdrop-filter: blur(12px);
    }

    .shimmer {
        background: linear-gradient(90deg, #374151 25%, #4b5563 50%, #374151 75%);
        background-size: 200% 100%;
    }
}
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-stats {
        grid-template-columns: 1fr;
    }

    .data-table-actions {
        flex-direction: column;
        gap: 0.5rem;
    }

    .search-input {
        width: 100%;
    }

    .modal-content {
        margin: 1rem;
        width: calc(100% - 2rem);
    }
}
