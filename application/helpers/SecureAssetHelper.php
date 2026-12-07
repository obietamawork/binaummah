<?php
/**
 * SecureAssetHelper
 * Membantu membangkitkan URL bertanda tangan untuk mengakses asset private
 * melalui assets/secure-asset.php yang memverifikasi HMAC + expiry.
 */

if (!function_exists('secure_asset_sign')) {
    /**
     * Hasilkan tuple [exp, sig] untuk asset tertentu.
     * Sig berbasis HMAC-SHA256 di atas: "asset|exp|session_id" dengan secret = csrf_token()
     *
     * @param string $asset    Nama file asset di folder private (mis. "admin.css" / "admin.js")
     * @param int    $ttl      Time-to-live dalam detik (default 300 detik)
     * @return array           [exp(int), sig(string base64url)]
     */
    function secure_asset_sign(string $asset, int $ttl = 300): array
    {
        ensure_session_started();
        $exp = time() + max(5, $ttl);
        $secret = csrf_token();
        $data = $asset . '|' . $exp . '|' . session_id();
        $raw = hash_hmac('sha256', $data, $secret, true);
        $sig = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        return [$exp, $sig];
    }
}

if (!function_exists('secure_asset_url')) {
    /**
     * Bangkitkan URL secure asset.
     *
     * Mendukung subdirektori aman (mis. "managers/LaporanManager.js").
     * Path akan dinormalisasi dan divalidasi server-side untuk mencegah traversal.
     *
     * @param string $assetFile Nama file di folder private, boleh dengan subpath relatif
     * @param int    $ttl       Time-to-live dalam detik
     * @return string           URL absolut ke assets/secure-asset.php dengan query bertanda tangan
     */
    function secure_asset_url(string $assetFile, int $ttl = 300): string
    {
        // Sanitasi: izinkan huruf, angka, dash, underscore, dot, dan forward slash untuk subpath
        $asset = preg_replace('/[^a-zA-Z0-9\-_.\/]/', '', $assetFile);
        // Normalisasi sederhana: hapus leading slash dan segmen '..'
        $asset = ltrim($asset, '/');
        // Hapus pola traversal
        while (strpos($asset, '..') !== false) {
            $asset = str_replace('..', '', $asset);
        }
        if ($asset === '' || $asset === '.' ) {
            return '';
        }
        list($exp, $sig) = secure_asset_sign($asset, $ttl);
        $query = http_build_query([
            'asset' => $asset,
            'exp'   => $exp,
            'sig'   => $sig,
        ]);
        return base_url('assets/secure-asset.php') . '?' . $query;
    }
}

if (!function_exists('secure_asset_tag')) {
    /**
     * Buat tag HTML untuk memuat asset private dengan mudah.
     *
     * @param 'css'|'js' $type Jenis asset
     * @param string $assetFile Nama file di folder private
     * @param int $ttl TTL dalam detik (default 300)
     * @param array $attrs Atribut tambahan (key=>value)
     * @return string HTML tag (<link> atau <script>)
     */
    function secure_asset_tag(string $type, string $assetFile, int $ttl = 300, array $attrs = []): string
    {
        $url = secure_asset_url($assetFile, $ttl);
        if ($url === '') return '';

        // Build atribut tambahan
        $attrStr = '';
        foreach ($attrs as $k => $v) {
            $k = preg_replace('/[^a-zA-Z0-9_\-:]/', '', (string)$k);
            if ($k === '') continue;
            $attrStr .= ' ' . $k . '="' . htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') . '"';
        }

        if ($type === 'css') {
            return '<link rel="stylesheet" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $attrStr . ' />';
        } elseif ($type === 'js') {
            return '<script src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $attrStr . '></script>';
        }
        return '';
    }
}
