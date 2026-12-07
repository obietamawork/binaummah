<?php
/**
 * CSP Helper
 * Provides global functions csp_nonce() and csp_attr() so views can safely
 * attach a CSP nonce to inline <script> / <style> tags, regardless of how
 * the view is included (with or without Controller::loadView()).
 *
 * This helper does NOT send any headers. CSP headers remain the responsibility
 * of controllers or specific standalone pages (e.g., 404.php) that bootstrap
 * their own headers when needed.
 */

if (!function_exists('csp_nonce')) {
    /**
     * Get or generate a per-request CSP nonce.
     */
    function csp_nonce(): string
    {
        if (empty($GLOBALS['CSP_NONCE'])) {
            try {
                $GLOBALS['CSP_NONCE'] = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
            } catch (\Exception $e) {
                $GLOBALS['CSP_NONCE'] = bin2hex(random_bytes(16));
            }
        }
        return $GLOBALS['CSP_NONCE'];
    }
}

if (!function_exists('csp_attr')) {
    /**
     * Return formatted nonce attribute to inject into HTML tags.
     * Example: echo '<script' . csp_attr() . '></script>';
     */
    function csp_attr(): string
    {
        $n = csp_nonce();
        return $n ? ' nonce="' . htmlspecialchars($n, ENT_QUOTES, 'UTF-8') . '"' : '';
    }
}
