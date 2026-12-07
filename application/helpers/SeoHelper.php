<?php
/**
 * SEO Helper Functions
 * Provides utilities for managing SEO metadata across pages
 */

if (!function_exists('set_seo_meta')) {
    /**
     * Set SEO metadata for current page
     * @param array $data Array containing: title, description, keywords, canonical, image
     */
    function set_seo_meta($data = []) {
        global $pageTitle, $seoDescription, $seoKeywords, $seoCanonical, $seoImage;

        if (isset($data['title'])) {
            $pageTitle = $data['title'];
        }
        if (isset($data['description'])) {
            $seoDescription = $data['description'];
        }
        if (isset($data['keywords'])) {
            $seoKeywords = $data['keywords'];
        }
        if (isset($data['canonical'])) {
            $seoCanonical = $data['canonical'];
        }
        if (isset($data['image'])) {
            $seoImage = $data['image'];
        }
    }
}

if (!function_exists('get_program_seo')) {
    /**
     * Generate SEO data for program detail page
     * @param array $program Program data from database
     * @return array SEO metadata
     */
    function get_program_seo($program) {
        $title = ($program['judul'] ?? 'Program Donasi') . ' - BINA UMMAH';
        $description = isset($program['deskripsi'])
            ? mb_substr(strip_tags($program['deskripsi']), 0, 155) . '...'
            : 'Salurkan donasi Anda untuk program ' . ($program['judul'] ?? 'kemanusiaan') . ' melalui BINA UMMAH. Donasi Anda akan disalurkan dengan transparan dan amanah.';

        $keywords = 'donasi ' . strtolower($program['judul'] ?? '') . ', ' .
                    ($program['kategori_nama'] ?? 'donasi online') . ', ' .
                    'program kemanusiaan, charity islam, sedekah online';

        $canonical = 'https://binaummah.com/program/' . ($program['slug'] ?? '');

        $image = isset($program['gambar']) && !empty($program['gambar'])
            ? asset_url($program['gambar'])
            : asset_url('images/og-image.jpg');

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'image' => $image
        ];
    }
}

if (!function_exists('get_dokumentasi_seo')) {
    /**
     * Generate SEO data for dokumentasi detail page
     * @param array $dokumentasi Dokumentasi data from database
     * @return array SEO metadata
     */
    function get_dokumentasi_seo($dokumentasi) {
        $title = ($dokumentasi['judul'] ?? 'Dokumentasi Kegiatan') . ' - BINA UMMAH';
        $description = isset($dokumentasi['deskripsi'])
            ? mb_substr(strip_tags($dokumentasi['deskripsi']), 0, 155) . '...'
            : 'Dokumentasi kegiatan penyaluran donasi dan program pemberdayaan masyarakat BINA UMMAH. Transparansi dan akuntabilitas dalam setiap langkah kebaikan.';

        $keywords = 'dokumentasi ' . strtolower($dokumentasi['judul'] ?? '') . ', ' .
                    'laporan kegiatan, transparansi donasi, penyaluran bantuan, dokumentasi charity';

        $canonical = 'https://binaummah.com/dokumentasi/' . ($dokumentasi['slug'] ?? '');

        // Get first image from media if available
        $image = asset_url('images/og-image.jpg');
        if (isset($dokumentasi['media']) && is_array($dokumentasi['media']) && count($dokumentasi['media']) > 0) {
            $firstMedia = $dokumentasi['media'][0];
            if (isset($firstMedia['file_path']) && !empty($firstMedia['file_path'])) {
                $image = asset_url($firstMedia['file_path']);
            }
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'image' => $image
        ];
    }
}

if (!function_exists('get_default_social_media')) {
    /**
     * Get default social media links
     * @return array Social media URLs
     */
    function get_default_social_media() {
        return [
            'instagram' => 'https://www.instagram.com/bmtbinaummah/',
            'facebook' => 'https://www.facebook.com/bmtbinaummah',
            'youtube' => 'https://www.youtube.com/@binaummahchannel117'
        ];
    }
}

if (!function_exists('get_default_contact_info')) {
    /**
     * Get default contact information
     * @return array Contact info
     */
    function get_default_contact_info() {
        return [
            'whatsapp' => '+62-812-2766-9277',
            'email' => 'info@binaummah.com',
            'alamat' => 'Jl. JAE Sumantoro No. 24, Sidoluhur, Godean, Sleman, Yogyakarta'
        ];
    }
}
