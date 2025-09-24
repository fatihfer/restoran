<?php
defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('generate_user_id')) {
    function generate_user_id($last_id = null)
    {
        if (!$last_id) {
            return "USR-001";
        }

        $num = (int) substr($last_id, -3);
        $num++;

        return "USR-" . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('generate_custom_id')) {
    function generate_custom_id($last_id = null, $prefix = 'STK')
    {
        if (!$last_id) {
            return $prefix . "-001";
        }

        // Ambil 3 digit terakhir
        $num = (int) substr($last_id, -3);
        $num++;

        return $prefix . "-" . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
}
