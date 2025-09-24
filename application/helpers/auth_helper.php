<?php
defined('BASEPATH') or exit('No direct script access allowed');



// 🔹 Cek login
function check_login()
{
    $CI =& get_instance();
    if (!$CI->session->userdata('id')) {
        $CI->output
            ->set_content_type('application/json')
            ->set_status_header(401)
            ->set_output(json_encode([
                'status' => false,
                'message' => 'Harus login terlebih dahulu'
            ]))
            ->_display();
        exit;
    }
}

// 🔹 Cek role
function check_role($role)
{
    $CI =& get_instance();
    if ($CI->session->userdata('role') !== $role) {
        $CI->output
            ->set_content_type('application/json')
            ->set_status_header(403)
            ->set_output(json_encode([
                'status' => false,
                'message' => 'Akses ditolak: butuh role ' . $role
            ]))
            ->_display();
        exit;
    }
}
