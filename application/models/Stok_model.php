<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stok_model extends CI_Model
{
    // Ambil semua stok
    public function get_all()
    {
        return $this->db->get_where('stok', ['is_deleted' => 0])->result();
    }

    // Ambil stok by ID
    public function get_by_id($id)
    {
        return $this->db->get_where('stok', ['id' => $id, 'is_deleted' => 0])->row();
    }

    // Ambil ID terakhir
    public function get_last_id()
    {
        $this->db->select('id');
        $this->db->from('stok');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $query = $this->db->get();
        return $query->row() ? $query->row()->id : null;
    }

    // Insert stok baru
    public function insert($data)
    {
        return $this->db->insert('stok', $data);
    }

    // Update stok
    public function update($id, $data)
    {
        return $this->db->where('id', $id)->update('stok', $data);
    }

    // Soft delete stok
    public function soft_delete($id)
    {
        return $this->db->where('id', $id)->update('stok', ['is_deleted' => 1]);
    }
}
