<?php
// application/helpers/DateHelper.php
// Helper untuk format tanggal/waktu Indonesia konsisten di seluruh admin panel

if (!function_exists('indo_datetime')) {
    function indo_datetime(?int $timestamp = null): string
    {
        // Jika tidak ada timestamp, gunakan waktu server saat ini
        $timestamp = $timestamp ?? time();

        // Array hari dan bulan dalam Bahasa Indonesia
        $days = [
            'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'
        ];
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        // Ambil komponen tanggal dari timestamp
        $w = (int) date('w', $timestamp);     // 0-6
        $d = (int) date('j', $timestamp);     // 1-31, tanpa leading zero
        $m = (int) date('n', $timestamp);     // 1-12
        $Y = date('Y', $timestamp);
        $H = date('H', $timestamp);
        $i = date('i', $timestamp);

        return sprintf('%s, %d %s %s, %s:%s', $days[$w], $d, $months[$m], $Y, $H, $i);
    }
}

if (!function_exists('indo_date')) {
    function indo_date(?int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $days = [
            'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'
        ];
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $w = (int) date('w', $timestamp);
        $d = (int) date('j', $timestamp);
        $m = (int) date('n', $timestamp);
        $Y = date('Y', $timestamp);
        return sprintf('%s, %d %s %s', $days[$w], $d, $months[$m], $Y);
    }
}
