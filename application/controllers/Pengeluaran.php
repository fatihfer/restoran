<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pengeluaran extends CI_Controller
{
    private $allowed_kategori = ['gaji', 'operasional', 'lainnya'];

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->helper(['url', 'id_helper', 'auth']);
        $this->load->library('session');
    }

    //list pengeluaran
    public function index()
    {
        check_login();

        $data = $this->db->get_where('pengeluaran', ['is_deleted' => 0])->result();

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Daftar pengeluaran',
                'data' => $data
            ]));
    }

    //create pengeluaran
    public function create()
    {
        check_login();
        check_role('staff_keuangan');

        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['jumlah']) || empty($body['kategori'])) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['status' => false, 'message' => 'Field jumlah dan kategori diperlukan']));
        }

        if (!in_array(strtolower($body['kategori']), $this->allowed_kategori)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode([
                    'status' => false,
                    'message' => 'Kategori tidak valid. Gunakan: gaji, operasional, lainnya'
                ]));
        }

        $last = $this->db->order_by('id', 'DESC')->get('pengeluaran')->row();
        $last_id = $last ? $last->id : null;
        $new_id = generate_custom_id($last_id, 'EXP');

        $insert = [
            'id'         => $new_id,
            'tanggal'    => $body['tanggal'] ?? date('Y-m-d'),
            'deskripsi'  => $body['deskripsi'] ?? 'Pengeluaran ' . $new_id,
            'jumlah'     => (float) $body['jumlah'],
            'kategori'   => strtolower($body['kategori']),
            'created_by' => $this->session->userdata('user_id') ?: 'USR-001',
            'is_deleted' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('pengeluaran', $insert);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Pengeluaran tercatat',
                'data' => $insert
            ]));
    }

    //edit pengeluaran
    public function update($id)
    {
        check_login();
        check_role('staff_keuangan');

        $row = $this->db->get_where('pengeluaran', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$row) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Pengeluaran tidak ditemukan']));
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $update = [];

        if (!empty($body['tanggal'])) $update['tanggal'] = $body['tanggal'];
        if (!empty($body['deskripsi'])) $update['deskripsi'] = $body['deskripsi'];
        if (isset($body['jumlah'])) $update['jumlah'] = (float) $body['jumlah'];
        if (!empty($body['kategori'])) {
            if (!in_array(strtolower($body['kategori']), $this->allowed_kategori)) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['status' => false, 'message' => 'Kategori tidak valid']));
            }
            $update['kategori'] = strtolower($body['kategori']);
        }

        if (empty($update)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['status' => false, 'message' => 'Tidak ada field yang diperbarui']));
        }

        $update['updated_at'] = date('Y-m-d H:i:s');

        $this->db->where('id', $id)->update('pengeluaran', $update);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Pengeluaran diperbarui']));
    }

    //delete pengeluaran
    public function delete($id)
    {
        check_login();
        check_role('staff_keuangan');

        $row = $this->db->get_where('pengeluaran', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$row) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Pengeluaran tidak ditemukan']));
        }

        $this->db->where('id', $id)->update('pengeluaran', [
            'is_deleted' => 1,
        ]);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Pengeluaran dihapus']));
    }
}
