<?php
class User {
    private Database $db;
    public function __construct(){ $this->db=Database::getInstance(); }
    public function getAll():array { return $this->db->fetchAll("SELECT id,nama,username,email,role,is_active,last_login,created_at FROM users ORDER BY nama"); }
    public function getById(int $id):?array { return $this->db->fetchOne("SELECT id,nama,username,email,role,is_active FROM users WHERE id=?",[$id]); }
    public function getTotalUsers():int { $r=$this->db->fetchOne("SELECT COUNT(*) AS t FROM users WHERE is_active=1");return(int)($r['t']??0); }
    public function create(array $d):array {
        if(empty($d['nama'])||empty($d['username'])||empty($d['password'])) return ['success'=>false,'message'=>'Nama, username, dan password wajib diisi.'];
        if($this->db->fetchOne("SELECT id FROM users WHERE username=?",[$d['username']])) return ['success'=>false,'message'=>'Username sudah digunakan.'];
        if(strlen($d['password'])<6) return ['success'=>false,'message'=>'Password minimal 6 karakter.'];
        $this->db->execute("INSERT INTO users(nama,username,password,email,role,is_active)VALUES(?,?,?,?,?,1)",[$d['nama'],$d['username'],password_hash($d['password'],PASSWORD_DEFAULT),$d['email']??null,$d['role']??'staff_gudang']);
        return ['success'=>true,'message'=>'User berhasil ditambahkan!'];
    }
    public function update(int $id,array $d):array {
        $ex=$this->getById($id);if(!$ex) return ['success'=>false,'message'=>'User tidak ditemukan.'];
        if(!empty($d['password'])&&strlen($d['password'])<6) return ['success'=>false,'message'=>'Password minimal 6 karakter.'];
        if(!empty($d['password'])) $this->db->execute("UPDATE users SET nama=?,username=?,email=?,role=?,is_active=?,password=? WHERE id=?",[$d['nama'],$d['username']??$ex['username'],$d['email']??null,$d['role']??$ex['role'],$d['is_active']??1,password_hash($d['password'],PASSWORD_DEFAULT),$id]);
        else $this->db->execute("UPDATE users SET nama=?,username=?,email=?,role=?,is_active=? WHERE id=?",[$d['nama'],$d['username']??$ex['username'],$d['email']??null,$d['role']??$ex['role'],$d['is_active']??1,$id]);
        return ['success'=>true,'message'=>'User berhasil diperbarui!'];
    }
    public function delete(int $id,int $curId):array {
        if($id===$curId) return ['success'=>false,'message'=>'Tidak bisa hapus akun sendiri.'];
        $u=$this->getById($id);if(!$u) return ['success'=>false,'message'=>'User tidak ditemukan.'];
        if($u['role']==='super_admin'){$c=$this->db->fetchOne("SELECT COUNT(*) AS t FROM users WHERE role='super_admin' AND is_active=1");if((int)($c['t']??0)<=1) return ['success'=>false,'message'=>'Tidak bisa hapus Super Admin terakhir.'];}
        $this->db->execute("DELETE FROM users WHERE id=?",[$id]);
        return ['success'=>true,'message'=>'User dihapus.'];
    }
    public function toggleStatus(int $id,int $curId):array {
        if($id===$curId) return ['success'=>false,'message'=>'Tidak bisa nonaktifkan akun sendiri.'];
        $u=$this->getById($id);if(!$u) return ['success'=>false,'message'=>'User tidak ditemukan.'];
        $newStatus=$u['is_active']?0:1;
        $this->db->execute("UPDATE users SET is_active=? WHERE id=?",[$newStatus,$id]);
        return ['success'=>true,'message'=>'Status user berhasil diubah.'];
    }
}
