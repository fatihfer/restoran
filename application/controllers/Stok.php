<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stok extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->helper(['url', 'id_helper']);
        $this->load->library('session');
        $this->load->model('Stok_model');
    }

    // List stok
    public function index()
    {
        $stok = $this->Stok_model->get_all();
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Data stok ditemukan',
                'data' => $stok
            ]));
    }

    // add stok
    public function create()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['nama_menu']) || empty($data['satuan'])) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['status' => false, 'message' => 'Field nama_menu dan satuan wajib diisi']));
        }

        $last_id = $this->Stok_model->get_last_id();
        $new_id  = generate_custom_id($last_id, 'STK');

        $insert = [
            'id'            => $new_id,
            'nama_menu'     => $data['nama_menu'],
            'satuan'        => $data['satuan'],
            'jumlah_awal'   => $data['jumlah_awal'] ?? 0,
            'jumlah_masuk'  => 0,
            'jumlah_keluar' => 0,
            'jumlah_sisa'   => $data['jumlah_awal'] ?? 0,
            'is_deleted'    => 0,
            'created_at'    => date('Y-m-d H:i:s')
        ];

        $this->Stok_model->insert($insert);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Stok berhasil ditambahkan',
                'data' => $insert
            ]));
    }

    // edit stok
    public function update($id)
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $stok = $this->Stok_model->get_by_id($id);

        if (!$stok) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Stok tidak ditemukan']));
        }

        $update = [
            'nama_menu'   => $data['nama_menu'] ?? $stok->nama_menu,
            'satuan'      => $data['satuan'] ?? $stok->satuan,
            'jumlah_sisa' => $data['jumlah_sisa'] ?? $stok->jumlah_sisa,
            'updated_at'  => date('Y-m-d H:i:s')
        ];

        $this->Stok_model->update($id, $update);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Stok berhasil diperbarui', 'data' => $update]));
    }

    // delete stok
    public function delete($id)
    {
        $stok = $this->Stok_model->get_by_id($id);

        if (!$stok) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Stok tidak ditemukan']));
        }

        $this->Stok_model->soft_delete($id);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Stok berhasil dihapus']));
    }
}
