<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pemasukan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->helper(['url', 'id_helper', 'auth']);
        $this->load->library('session');
    }

    //list semua pemasukan
    public function index()
    {
        check_login();

        $data = $this->db->get_where('pemasukan', ['is_deleted' => 0])->result();

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Daftar pemasukan',
                'data' => $data
            ]));
    }

    //create pemasukan
    public function create()
    {
        check_login();
        check_role('staff_keuangan');

        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['jumlah'])) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode([
                    'status' => false,
                    'message' => 'Field jumlah diperlukan'
                ]));
        }

        $last = $this->db->order_by('id', 'DESC')->get('pemasukan')->row();
        $last_id = $last ? $last->id : null;
        $new_id = generate_custom_id($last_id, 'INC');

        $insert = [
            'id'         => $new_id,
            'tanggal'    => $body['tanggal'] ?? date('Y-m-d'),
            'deskripsi'  => $body['deskripsi'] ?? 'Pemasukan ' . $new_id,
            'jumlah'     => (float) $body['jumlah'],
            'created_by' => $this->session->userdata('user_id') ?: 'USR-001',
            'is_deleted' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('pemasukan', $insert);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Pemasukan tercatat',
                'data' => $insert
            ]));
    }

    //edit pemasukan
    public function update($id)
    {
        check_login();
        check_role('staff_keuangan');

        $row = $this->db->get_where('pemasukan', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$row) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Pemasukan tidak ditemukan']));
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $update = [];

        if (!empty($body['tanggal'])) $update['tanggal'] = $body['tanggal'];
        if (!empty($body['deskripsi'])) $update['deskripsi'] = $body['deskripsi'];
        if (isset($body['jumlah'])) $update['jumlah'] = (float) $body['jumlah'];

        if (empty($update)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['status' => false, 'message' => 'Tidak ada field yang diperbarui']));
        }

        $update['updated_at'] = date('Y-m-d H:i:s');

        $this->db->where('id', $id)->update('pemasukan', $update);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Pemasukan diperbarui']));
    }

    // delete pemasukan
    public function delete($id)
    {
        check_login();
        check_role('staff_keuangan');

        $row = $this->db->get_where('pemasukan', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$row) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Pemasukan tidak ditemukan']));
        }

        $this->db->where('id', $id)->update('pemasukan', [
            'is_deleted' => 1,
        ]);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Pemasukan dihapus']));
    }
}
