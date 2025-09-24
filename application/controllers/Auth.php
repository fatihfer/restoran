<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->helper(['url']);
        $this->load->library('session');
    }

    //  Login
    public function login()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['username']) || empty($data['password'])) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['status' => false, 'message' => 'Username & password wajib diisi']));
        }

        // cek user di db
        $user = $this->db->get_where('users', [
            'username' => $data['username'],
            'is_deleted' => 0
        ])->row();

        if (!$user) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'User tidak ditemukan']));
        }

        // cek password
        if (!password_verify($data['password'], $user->password)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(401)
                ->set_output(json_encode(['status' => false, 'message' => 'Password salah']));
        }

        // set session
        $this->session->set_userdata([
            'id' => $user->id,
            'username' => $user->username,
            'role' => $user->role
        ]);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Login berhasil',
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'role' => $user->role
                ]
            ]));
    }

    //  Logout
    public function logout()
    {
        $this->session->sess_destroy();

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Logout berhasil']));
    }

    // cek siapa login
    public function me()
    {
        if (!$this->session->userdata('id')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(401)
                ->set_output(json_encode(['status' => false, 'message' => 'Belum login']));
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'user' => [
                    'id' => $this->session->userdata('id'),
                    'username' => $this->session->userdata('username'),
                    'role' => $this->session->userdata('role')
                ]
            ]));
    }
}
