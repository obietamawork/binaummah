<?php
// Simple per-session rate limiter helper
if (!function_exists('rate_limit_allow')) {
    function rate_limit_allow(string $key, int $max, int $windowSeconds): bool {
        ensure_session_started();
        $now = time();
        if (!isset($_SESSION['__rl'])) { $_SESSION['__rl'] = []; }
        $b =& $_SESSION['__rl'];
        if (!isset($b[$key]) || ($b[$key]['reset'] ?? 0) <= $now) {
            $b[$key] = ['count'=>0,'reset'=>$now + $windowSeconds];
        }
        $b[$key]['count']++;
        return $b[$key]['count'] <= $max;
    }
}
?>
