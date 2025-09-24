<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stokmutasi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->helper(['url', 'id_helper', 'auth']);
        $this->load->library('session');
    }

    // List mutasi
    public function index()
    {
        check_login();

        $mutasi = $this->db->get_where('stok_mutasi', ['is_deleted' => 0])->result();
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Data mutasi ditemukan',
                'data' => $mutasi
            ]));
    }

    // Tambah mutasi stok
    public function create()
    {
        check_login();
        check_role('staff_gudang');

        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['stok_id']) || empty($data['tipe']) || empty($data['jumlah'])) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['status' => false, 'message' => 'Field stok_id, tipe, jumlah wajib diisi']));
        }

        $stok = $this->db->get_where('stok', ['id' => $data['stok_id'], 'is_deleted' => 0])->row();
        if (!$stok) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Stok tidak ditemukan']));
        }

        $last = $this->db->order_by('id', 'DESC')->get('stok_mutasi')->row();
        $last_id = $last ? $last->id : null;
        $new_id = generate_custom_id($last_id, 'MTS');

        $insert = [
            'id'         => $new_id,
            'stok_id'    => $data['stok_id'],
            'tanggal'    => $data['tanggal'] ?? date('Y-m-d'),
            'tipe'       => $data['tipe'],
            'jumlah'     => (int) $data['jumlah'],
            'keterangan' => $data['keterangan'] ?? ucfirst($data['tipe']) . " " . $data['jumlah'] . " " . $stok->nama_menu,
            'created_by' => $this->session->userdata('user_id'),
            'is_deleted' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];

        // update stok sesuai tipe
        $jumlah_baru = $stok->jumlah_sisa;
        if (in_array($data['tipe'], ['produksi', 'masuk'])) {
            $jumlah_baru += $data['jumlah'];
            $this->db->set('jumlah_masuk', 'jumlah_masuk+' . (int)$data['jumlah'], false);
        } else {
            $jumlah_baru -= $data['jumlah'];
            $this->db->set('jumlah_keluar', 'jumlah_keluar+' . (int)$data['jumlah'], false);
        }

        $this->db->where('id', $data['stok_id'])->update('stok', ['jumlah_sisa' => $jumlah_baru]);
        $this->db->insert('stok_mutasi', $insert);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Mutasi berhasil dicatat',
                'data' => $insert
            ]));
    }

    // edit mutasi stok
    public function update($id)
    {
        check_login();
        check_role('staff_gudang');

        $data = json_decode(file_get_contents('php://input'), true);
        $mutasi = $this->db->get_where('stok_mutasi', ['id' => $id, 'is_deleted' => 0])->row();

        if (!$mutasi) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Mutasi tidak ditemukan']));
        }

        $stok = $this->db->get_where('stok', ['id' => $mutasi->stok_id, 'is_deleted' => 0])->row();

        // rollback stok lama
        if (in_array($mutasi->tipe, ['produksi', 'masuk'])) {
            $stok->jumlah_sisa -= $mutasi->jumlah;
        } else {
            $stok->jumlah_sisa += $mutasi->jumlah;
        }

        // update stok baru
        if (in_array($data['tipe'], ['produksi', 'masuk'])) {
            $stok->jumlah_sisa += $data['jumlah'];
        } else {
            $stok->jumlah_sisa -= $data['jumlah'];
        }

        $this->db->where('id', $stok->id)->update('stok', ['jumlah_sisa' => $stok->jumlah_sisa]);

        $update = [
            'tipe'       => $data['tipe'],
            'jumlah'     => $data['jumlah'],
            'tanggal'    => $data['tanggal'] ?? $mutasi->tanggal,
            'keterangan' => $data['keterangan'] ?? $mutasi->keterangan,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $id)->update('stok_mutasi', $update);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Mutasi berhasil diperbarui', 'data' => $update]));
    }

    // delete
    public function delete($id)
    {
        check_login();
        check_role('staff_gudang');

        $mutasi = $this->db->get_where('stok_mutasi', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$mutasi) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Mutasi tidak ditemukan']));
        }

        $stok = $this->db->get_where('stok', ['id' => $mutasi->stok_id, 'is_deleted' => 0])->row();

        if (in_array($mutasi->tipe, ['produksi', 'masuk'])) {
            $stok->jumlah_sisa -= $mutasi->jumlah;
        } else {
            $stok->jumlah_sisa += $mutasi->jumlah;
        }

        $this->db->where('id', $stok->id)->update('stok', ['jumlah_sisa' => $stok->jumlah_sisa]);
        $this->db->where('id', $id)->update('stok_mutasi', ['is_deleted' => 1]);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Mutasi berhasil dihapus']));
    }
}
