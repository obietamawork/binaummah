<?php
/**
 * Maps Helper - Fallback untuk Google Maps
 */

class MapsHelper {
    /**
     * Generate OpenStreetMap embed URL dengan marker
     */
    static function getOpenStreetMapEmbed($lat, $lng, $zoom = 15) {
        // OpenStreetMap embed URL dengan marker yang lebih akurat
        $minLng = $lng - 0.01;
        $minLat = $lat - 0.01;
        $maxLng = $lng + 0.01;
        $maxLat = $lat + 0.01;

        return "https://www.openstreetmap.org/export/embed.html?" .
               "bbox={$minLng}%2C{$minLat}%2C{$maxLng}%2C{$maxLat}" .
               "&layer=mapnik" .
               "&marker={$lat}%2C{$lng}";
    }

    /**
     * Generate static map image URL
     */
    static function getStaticMapUrl($lat, $lng, $zoom = 15, $width = 600, $height = 300) {
        return self::getOpenStreetMapEmbed($lat, $lng, $zoom);
    }

    /**
     * Generate alternative map providers
     */
    static function getAlternativeMaps() {
        return [
            'openstreetmap' => [
                'name' => 'OpenStreetMap',
                'url' => 'https://www.openstreetmap.org/?mlat=-7.768611&mlon=110.293323#map=15/-7.768611/110.293323',
                'embed' => 'https://www.openstreetmap.org/export/embed.html?bbox=110.283323%2C-7.778611%2C110.303323%2C-7.758611&layer=mapnik&marker=-7.768611%2C110.293323'
            ],
            'google_maps' => [
                'name' => 'Google Maps',
                'url' => 'https://maps.app.goo.gl/7gbe6ow6RnE4iU2u6',
                'embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3952.564!2d110.293323!3d-7.768611!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a599bbab8c2c1%3A0x2305c2023b9b5a0e!2sJl.%20JAE%20Sumantoro%20No.24%2C%20Sidoluhur%2C%20Godean%2C%20Sleman%20Regency%2C%20Special%20Region%20of%20Yogyakarta!5e0!3m2!1sen!2sid!4v1642584651234!5m2!1sen!2sid'
            ],
            'coordinates' => [
                'lat' => -7.768611,
                'lng' => 110.293323,
                'address' => 'Jl. JAE Sumantoro No. 24, Sidoluhur, Godean, Sleman, Yogyakarta'
            ]
        ];
    }

    /**
     * Generate smart maps HTML dengan fallback system
     */
    static function generateSmartMapsHTML($lat = -7.768611, $lng = 110.293323) {
        $maps = self::getAlternativeMaps();
        $osmEmbed = self::getOpenStreetMapEmbed($lat, $lng);

        return [
            'google_embed' => $maps['google_maps']['embed'],
            'osm_embed' => $osmEmbed,
            'google_link' => $maps['google_maps']['url'],
            'osm_link' => $maps['openstreetmap']['url'],
            'coordinates' => $maps['coordinates']
        ];
    }
}
