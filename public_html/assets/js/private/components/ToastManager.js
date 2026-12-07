/**
 * ToastManager - Modern toast notification component
 * Handles multiple toast types with animations and auto-dismiss
 * Supports persistent toasts, actions, and custom styling
 */

export class ToastManager {
    #container = null;
    #toasts = new Map();
    #maxToasts = 5;
    #defaultDuration = 5000;

    constructor(options = {}) {
        this.config = {
            maxToasts: options.maxToasts || 5,
            position: options.position || 'top-right',
            defaultDuration: options.defaultDuration || 5000,
            animationDuration: options.animationDuration || 300,
            spacing: options.spacing || 12,
            zIndex: options.zIndex || 9999
        };

        this.#addStyles(); // Add CSS styles when instance is created
        this.#createContainer();
        this.log('🔧 ToastManager initialized');
    }

    /**
     * Show a toast notification
     */
    show(message, type = 'info', duration = null, options = {}) {
        const toastConfig = {
            id: this.#generateId(),
            message,
            type,
            duration: duration ?? this.config.defaultDuration,
            persistent: options.persistent || false,
            dismissible: options.dismissible !== false,
            title: options.title,
            icon: options.icon,
            action: options.action,
            requireConfirmation: options.requireConfirmation || false,
            sound: options.sound || false,
            className: options.className || '',
            ...options
        };

        // Remove oldest toast if at limit
        if (this.#toasts.size >= this.config.maxToasts) {
            const oldestId = this.#toasts.keys().next().value;
            this.dismiss(oldestId);
        }

        const toastElement = this.#createToastElement(toastConfig);
        this.#container.appendChild(toastElement);
        this.#toasts.set(toastConfig.id, { config: toastConfig, element: toastElement });

        // Animate in
        requestAnimationFrame(() => {
            toastElement.classList.add('toast-show');
        });

        // Auto dismiss if not persistent
        if (!toastConfig.persistent && toastConfig.duration > 0) {
            setTimeout(() => {
                this.dismiss(toastConfig.id);
            }, toastConfig.duration);
        }

        this.log(`📨 Toast shown: ${type} - ${message}`);
        return toastConfig.id;
    }

    /**
     * Dismiss a specific toast
     */
    dismiss(toastId) {
        const toast = this.#toasts.get(toastId);
        if (!toast) return;

        const { element } = toast;

        // Animate out
        element.classList.remove('toast-show');
        element.classList.add('toast-hide');

        setTimeout(() => {
            if (element.parentNode) {
                element.parentNode.removeChild(element);
            }
            this.#toasts.delete(toastId);
        }, this.config.animationDuration);

        this.log(`📨 Toast dismissed: ${toastId}`);
    }

    /**
     * Dismiss all toasts
     */
    dismissAll() {
        const toastIds = Array.from(this.#toasts.keys());
        toastIds.forEach(id => this.dismiss(id));
        this.log('📨 All toasts dismissed');
    }

    /**
     * Create toast container
     */
    #createContainer() {
        if (this.#container) return;

        this.#container = document.createElement('div');
        this.#container.className = `toast-container toast-${this.config.position}`;
        this.#container.style.cssText = `
            position: fixed;
            z-index: ${this.config.zIndex};
            pointer-events: none;
            ${this.#getPositionStyles()}
        `;

        document.body.appendChild(this.#container);
    }

    /**
     * Get position styles based on config
     */
    #getPositionStyles() {
        const spacing = `${this.config.spacing}px`;

        switch (this.config.position) {
            case 'top-right':
                return `top: ${spacing}; right: ${spacing};`;
            case 'top-left':
                return `top: ${spacing}; left: ${spacing};`;
            case 'bottom-right':
                return `bottom: ${spacing}; right: ${spacing};`;
            case 'bottom-left':
                return `bottom: ${spacing}; left: ${spacing};`;
            case 'top-center':
                return `top: ${spacing}; left: 50%; transform: translateX(-50%);`;
            case 'bottom-center':
                return `bottom: ${spacing}; left: 50%; transform: translateX(-50%);`;
            default:
                return `top: ${spacing}; right: ${spacing};`;
        }
    }

    /**
     * Create individual toast element
     */
    #createToastElement(config) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${config.type} ${config.className}`;
        toast.style.cssText = `
            pointer-events: auto;
            margin-bottom: ${this.config.spacing}px;
            opacity: 0;
            transform: translateX(100%);
            transition: all ${this.config.animationDuration}ms cubic-bezier(0.4, 0, 0.2, 1);
            max-width: 400px;
            min-width: 300px;
            background: ${this.#getBackgroundColor(config.type)};
            color: white;
            padding: 16px;
            border-radius: 8px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border-left: 4px solid ${this.#getBorderColor(config.type)};
            position: relative;
            overflow: hidden;
        `;

        // Create content
        const content = this.#createToastContent(config);
        toast.appendChild(content);

        // Add dismiss button if dismissible
        if (config.dismissible) {
            const dismissBtn = this.#createDismissButton(config.id);
            toast.appendChild(dismissBtn);
        }

        return toast;
    }

    /**
     * Create toast content
     */
    #createToastContent(config) {
        const content = document.createElement('div');
        content.className = 'toast-content';
        content.style.cssText = 'display: flex; align-items: flex-start; gap: 12px;';

        // Icon
        if (config.icon || this.#getDefaultIcon(config.type)) {
            const icon = document.createElement('div');
            icon.className = 'toast-icon';
            icon.style.cssText = 'font-size: 20px; margin-top: 2px; flex-shrink: 0;';
            icon.textContent = config.icon || this.#getDefaultIcon(config.type);
            content.appendChild(icon);
        }

        // Text content
        const textContent = document.createElement('div');
        textContent.className = 'toast-text';
        textContent.style.cssText = 'flex: 1; min-width: 0;';

        // Title
        if (config.title) {
            const title = document.createElement('div');
            title.className = 'toast-title';
            title.style.cssText = 'font-weight: 600; margin-bottom: 4px; font-size: 14px;';
            title.textContent = config.title;
            textContent.appendChild(title);
        }

        // Message
        const message = document.createElement('div');
        message.className = 'toast-message';
        message.style.cssText = 'font-size: 13px; line-height: 1.4; opacity: 0.95;';
        message.innerHTML = config.message; // Allow HTML in messages
        textContent.appendChild(message);

        // Action button
        if (config.action) {
            const actionBtn = document.createElement('button');
            actionBtn.className = 'toast-action';
            actionBtn.style.cssText = `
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
            `;
            actionBtn.textContent = config.action.text || 'Action';

            actionBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (config.action.handler) {
                    config.action.handler(config.id);
                }
                if (!config.action.keepOpen) {
                    this.dismiss(config.id);
                }
            });

            actionBtn.addEventListener('mouseenter', () => {
                actionBtn.style.backgroundColor = 'rgba(255, 255, 255, 0.3)';
            });

            actionBtn.addEventListener('mouseleave', () => {
                actionBtn.style.backgroundColor = 'rgba(255, 255, 255, 0.2)';
            });

            textContent.appendChild(actionBtn);
        }

        content.appendChild(textContent);
        return content;
    }

    /**
     * Create dismiss button
     */
    #createDismissButton(toastId) {
        const button = document.createElement('button');
        button.className = 'toast-dismiss';
        button.style.cssText = `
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
        `;
        button.innerHTML = '×';
        button.setAttribute('aria-label', 'Dismiss notification');

        button.addEventListener('click', (e) => {
            e.stopPropagation();
            this.dismiss(toastId);
        });

        button.addEventListener('mouseenter', () => {
            button.style.backgroundColor = 'rgba(255, 255, 255, 0.3)';
        });

        button.addEventListener('mouseleave', () => {
            button.style.backgroundColor = 'rgba(255, 255, 255, 0.2)';
        });

        return button;
    }

    /**
     * Get background color for toast type
     */
    #getBackgroundColor(type) {
        const colors = {
            success: 'linear-gradient(135deg, #10b981, #059669)',
            error: 'linear-gradient(135deg, #ef4444, #dc2626)',
            warning: 'linear-gradient(135deg, #f59e0b, #d97706)',
            info: 'linear-gradient(135deg, #3b82f6, #2563eb)',
            donation: 'linear-gradient(135deg, #10b981, #059669)', // Special for donations
            default: 'linear-gradient(135deg, #6b7280, #4b5563)'
        };

        return colors[type] || colors.default;
    }

    /**
     * Get border color for toast type
     */
    #getBorderColor(type) {
        const colors = {
            success: '#047857',
            error: '#b91c1c',
            warning: '#b45309',
            info: '#1d4ed8',
            donation: '#047857',
            default: '#374151'
        };

        return colors[type] || colors.default;
    }

    /**
     * Get default icon for toast type
     */
    #getDefaultIcon(type) {
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️',
            donation: '💰',
            default: '📢'
        };

        return icons[type] || icons.default;
    }

    /**
     * Generate unique ID
     */
    #generateId() {
        return `toast-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
    }

    /**
     * Add CSS animations to document
     */
    #addStyles() {
        if (document.getElementById('toast-styles')) return;

        const style = document.createElement('style');
        style.id = 'toast-styles';
        // Attach CSP nonce if available (Strategy A - strict CSP, no unsafe-inline)
        try {
            const nonceMeta = document.querySelector('meta[name="csp-nonce"]');
            const nonce = (nonceMeta && nonceMeta.getAttribute('content'))
                || (window.__CSP_NONCE__)
                || (document.currentScript && document.currentScript.nonce)
                || (document.querySelector('script[nonce]') && document.querySelector('script[nonce]')?.getAttribute('nonce'));
            if (nonce) {
                style.setAttribute('nonce', nonce);
            } else if (window.isDevelopment) {
                console.warn('[ToastManager] CSP nonce tidak ditemukan saat inject style');
            }
        } catch (e) { if (window?.isDevelopment) console.warn('[ToastManager] Gagal set nonce style', e); }
        style.textContent = `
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
        `;

        document.head.appendChild(style);
    }

    /**
     * Get active toasts count
     */
    getActiveCount() {
        return this.#toasts.size;
    }

    /**
     * Get all active toast IDs
     */
    getActiveToasts() {
        return Array.from(this.#toasts.keys());
    }

    /**
     * Destroy toast manager
     */
    destroy() {
        this.dismissAll();

        if (this.#container && this.#container.parentNode) {
            this.#container.parentNode.removeChild(this.#container);
            this.#container = null;
        }

        this.log('🧹 ToastManager destroyed');
    }

    /**
     * Logging method
     */
    log(...args) {
        console.log('[ToastManager]', ...args);
    }
}
