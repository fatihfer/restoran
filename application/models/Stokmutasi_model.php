<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stokmutasi_model extends CI_Model
{
    public function get_all()
    {
        return $this->db->get('stok_mutasi')->result();
    }

    public function insert($data)
    {
        return $this->db->insert('stok_mutasi', $data);
    }

    public function get_last_id()
    {
        $this->db->select('id');
        $this->db->from('stok_mutasi');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $query = $this->db->get();
        return $query->row() ? $query->row()->id : null;
    }
}
