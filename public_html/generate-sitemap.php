<?php
/**
 * Dynamic Sitemap Generator for BINA UMMAH
 * Generates sitemap.xml from database (programs, dokumentasi, etc.)
 *
 * Usage: Run this script manually or via cron to update sitemap.xml
 * php generate-sitemap.php
 */

// Set proper timezone
date_default_timezone_set('Asia/Jakarta');

// Define project root
define('PROJECT_ROOT', dirname(__DIR__));

// Load database config
require_once PROJECT_ROOT . '/application/config/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    // Start XML
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . PHP_EOL;
    $xml .= '        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"' . PHP_EOL;
    $xml .= '        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9' . PHP_EOL;
    $xml .= '        http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">' . PHP_EOL . PHP_EOL;

    $baseUrl = 'https://binaummah.com';
    $today = date('Y-m-d');

    // Static pages
    $staticPages = [
        ['url' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
        ['url' => '/donasi', 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['url' => '/tentang', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['url' => '/dokumentasi', 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['url' => '/program', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ];

    foreach ($staticPages as $page) {
        $xml .= '    <url>' . PHP_EOL;
        $xml .= '        <loc>' . $baseUrl . $page['url'] . '</loc>' . PHP_EOL;
        $xml .= '        <lastmod>' . $today . '</lastmod>' . PHP_EOL;
        $xml .= '        <changefreq>' . $page['changefreq'] . '</changefreq>' . PHP_EOL;
        $xml .= '        <priority>' . $page['priority'] . '</priority>' . PHP_EOL;
        $xml .= '    </url>' . PHP_EOL . PHP_EOL;
    }

    // Dynamic: Program pages (only published/active programs)
    $stmt = $db->prepare("
        SELECT slug, tanggal_dibuat
        FROM program_donasi
        WHERE status = 'aktif'
        ORDER BY tanggal_dibuat DESC
    ");
    $stmt->execute();
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($programs as $program) {
        $lastmod = $program['tanggal_dibuat'] ?? $today;
        $lastmodDate = date('Y-m-d', strtotime($lastmod));        $xml .= '    <url>' . PHP_EOL;
        $xml .= '        <loc>' . $baseUrl . '/program/' . htmlspecialchars($program['slug']) . '</loc>' . PHP_EOL;
        $xml .= '        <lastmod>' . $lastmodDate . '</lastmod>' . PHP_EOL;
        $xml .= '        <changefreq>monthly</changefreq>' . PHP_EOL;
        $xml .= '        <priority>0.7</priority>' . PHP_EOL;
        $xml .= '    </url>' . PHP_EOL . PHP_EOL;
    }

    // Dynamic: Dokumentasi pages (if table exists)
    try {
        $stmt = $db->prepare("
            SELECT slug, tanggal_diperbarui, tanggal_dibuat
            FROM dokumentasi
            WHERE status_publikasi = 'aktif'
            ORDER BY tanggal_diperbarui DESC
        ");
        $stmt->execute();
        $dokumentasi = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($dokumentasi as $dok) {
            $lastmod = $dok['tanggal_diperbarui'] ?? $dok['tanggal_dibuat'] ?? $today;
            $lastmodDate = date('Y-m-d', strtotime($lastmod));            $xml .= '    <url>' . PHP_EOL;
            $xml .= '        <loc>' . $baseUrl . '/dokumentasi/' . htmlspecialchars($dok['slug']) . '</loc>' . PHP_EOL;
            $xml .= '        <lastmod>' . $lastmodDate . '</lastmod>' . PHP_EOL;
            $xml .= '        <changefreq>monthly</changefreq>' . PHP_EOL;
            $xml .= '        <priority>0.6</priority>' . PHP_EOL;
            $xml .= '    </url>' . PHP_EOL . PHP_EOL;
        }
    } catch (Exception $e) {
        // Table doesn't exist or error, skip
        echo "Note: dokumentasi table not found or error: " . $e->getMessage() . PHP_EOL;
    }

    // Close XML
    $xml .= '</urlset>' . PHP_EOL;

    // Write to file
    $sitemapPath = PROJECT_ROOT . '/public_html/sitemap.xml';
    if (file_put_contents($sitemapPath, $xml)) {
        echo "✅ Sitemap generated successfully!" . PHP_EOL;
        echo "📄 Location: $sitemapPath" . PHP_EOL;
        echo "🔗 Programs: " . count($programs) . PHP_EOL;
        echo "📅 Last updated: $today" . PHP_EOL;
    } else {
        echo "❌ Error writing sitemap file!" . PHP_EOL;
    }

} catch (Exception $e) {
    echo "❌ Error generating sitemap: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
