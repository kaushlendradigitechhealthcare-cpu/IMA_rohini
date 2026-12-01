<?php
/**
 * Google Map helpers – used by the Contact page and the home "Visit us" section.
 * Admin > Site Settings > Contact controls:  map_embed (iframe src)  and  map_link (Google Maps / directions link).
 * If map_embed is empty the map is built from the address, so a map always shows once an address is saved.
 */
if (!function_exists('map_embed_url')) {
    function map_embed_url(): string
    {
        $src = trim((string) setting('map_embed'));
        if ($src !== '' && preg_match('~^https://www\.google\.com/maps/embed~', $src)) return $src;
        $addr = trim((string) setting('address'));
        return $addr !== '' ? 'https://maps.google.com/maps?q=' . rawurlencode($addr) . '&z=15&output=embed' : '';
    }
    /** "Get Directions" / "Open in Google Maps" target. */
    function map_link_url(): string
    {
        $l = trim((string) setting('map_link'));
        if ($l !== '' && preg_match('~^https?://~i', $l)) return $l;
        $addr = trim((string) setting('address'));
        return $addr !== '' ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($addr) : '';
    }
}
