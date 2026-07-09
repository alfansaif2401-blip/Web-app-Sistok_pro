<?php
class Kategori {
    private Database $db;
    public function __construct(){ $this->db=Database::getInstance(); }
    public function getAll():array { return $this->db->fetchAll("SELECT k.*,COUNT(b.id) AS jumlah FROM kategori k LEFT JOIN barang b ON k.id=b.kategori_id GROUP BY k.id ORDER BY k.nama"); }
    public function getAllSimple():array { return $this->db->fetchAll("SELECT id,nama FROM kategori ORDER BY nama"); }
    public function getById(int $id):?array { return $this->db->fetchOne("SELECT * FROM kategori WHERE id=?",[$id]); }
    public function getTotalKategori():int { $r=$this->db->fetchOne("SELECT COUNT(*) AS t FROM kategori");return(int)($r['t']??0); }
    public function create(array $d):array {
        if(empty($d['nama'])) return ['success'=>false,'message'=>'Nama kategori wajib diisi.'];
        $this->db->execute("INSERT INTO kategori(nama,deskripsi)VALUES(?,?)",[$d['nama'],$d['deskripsi']??null]);
        return ['success'=>true,'message'=>'Kategori berhasil ditambahkan!'];
    }
    public function update(int $id,array $d):array {
        if(empty($d['nama'])) return ['success'=>false,'message'=>'Nama wajib diisi.'];
        $this->db->execute("UPDATE kategori SET nama=?,deskripsi=? WHERE id=?",[$d['nama'],$d['deskripsi']??null,$id]);
        return ['success'=>true,'message'=>'Kategori berhasil diperbarui!'];
    }
    public function delete(int $id):array {
        $u=$this->db->fetchOne("SELECT COUNT(*) AS t FROM barang WHERE kategori_id=?",[$id]);
        if((int)($u['t']??0)>0) return ['success'=>false,'message'=>'Kategori masih digunakan oleh barang.'];
        $this->db->execute("DELETE FROM kategori WHERE id=?",[$id]);
        return ['success'=>true,'message'=>'Kategori dihapus.'];
    }
}
