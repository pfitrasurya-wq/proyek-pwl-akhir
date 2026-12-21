<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('room_photo_url')) {
    /**
     * Mengubah nilai foto dari database menjadi URL yang bisa dipakai View.
     * Nilai http(s) dipertahankan, sedangkan path lokal diberi base URL aplikasi.
     */
    function room_photo_url(?string $photo): string
    {
        if ($photo === null || $photo === '') {
            return '';
        }

        return str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')
            ? $photo
            : base_url($photo);
    }
}
