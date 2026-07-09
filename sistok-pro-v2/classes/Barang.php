<?php
class Barang {
    private Database $db;
    public function __construct(){ $this->db=Database::getInstance(); }

    public function getAll():array {
        return $this->db->fetchAll("SELECT b.*,k.nama AS kategori_nama FROM barang b LEFT JOIN kategori k ON b.kategori_id=k.id ORDER BY b.created_at DESC");
    }
    public function getById(int $id):?array {
        return $this->db->fetchOne("SELECT b.*,k.nama AS kategori_nama FROM barang b LEFT JOIN kategori k ON b.kategori_id=k.id WHERE b.id=?",[$id]);
    }
    public function create(array $d):array {
        if(empty($d['nama'])) return ['success'=>false,'message'=>'Nama barang wajib diisi.'];
        if(empty($d['sku'])) $d['sku']=$this->generateSku($d['kategori_id']??null);
        elseif($this->skuExists($d['sku'])) return ['success'=>false,'message'=>'SKU sudah digunakan.'];
        try {
            $this->db->execute("INSERT INTO barang (sku,nama,kategori_id,harga,stok,stok_minimum,lokasi_rak,deskripsi,satuan,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)",
                [$d['sku'],$d['nama'],$d['kategori_id']??null,$d['harga']??0,$d['stok']??0,$d['stok_minimum']??STOK_MINIMUM,$d['lokasi_rak']??null,$d['deskripsi']??null,$d['satuan']??'pcs',$d['created_by']??null]);
            $id=(int)$this->db->lastInsertId();
            if(($d['stok']??0)>0) $this->addHistory($id,$d['created_by']??null,'masuk',$d['stok'],0,$d['stok'],'Stok awal');
            return ['success'=>true,'message'=>'Barang berhasil ditambahkan!','id'=>$id,'sku'=>$d['sku']];
        } catch(PDOException $e){ return ['success'=>false,'message'=>'Gagal: '.$e->getMessage()]; }
    }
    public function update(int $id,array $d):array {
        $ex=$this->getById($id); if(!$ex) return ['success'=>false,'message'=>'Barang tidak ditemukan.'];
        if(empty($d['nama'])) return ['success'=>false,'message'=>'Nama wajib diisi.'];
        if(!empty($d['sku'])&&$d['sku']!==$ex['sku']&&$this->skuExists($d['sku'],$id)) return ['success'=>false,'message'=>'SKU sudah digunakan.'];
        $stokLama=(int)$ex['stok']; $stokBaru=(int)($d['stok']??$stokLama);
        $this->db->execute("UPDATE barang SET sku=?,nama=?,kategori_id=?,harga=?,stok=?,stok_minimum=?,lokasi_rak=?,deskripsi=?,satuan=?,updated_by=?,updated_at=NOW() WHERE id=?",
            [$d['sku']??$ex['sku'],$d['nama'],$d['kategori_id']??null,$d['harga']??0,$stokBaru,$d['stok_minimum']??STOK_MINIMUM,$d['lokasi_rak']??null,$d['deskripsi']??null,$d['satuan']??'pcs',$d['updated_by']??null,$id]);
        if($stokLama!==$stokBaru) $this->addHistory($id,$d['updated_by']??null,'adjustment',abs($stokBaru-$stokLama),$stokLama,$stokBaru,'Penyesuaian via edit');
        return ['success'=>true,'message'=>'Barang berhasil diperbarui!'];
    }
    public function delete(int $id):array {
        if(!$this->getById($id)) return ['success'=>false,'message'=>'Barang tidak ditemukan.'];
        $this->db->execute("DELETE FROM barang WHERE id=?",[$id]);
        return ['success'=>true,'message'=>'Barang berhasil dihapus.'];
    }
    public function updateStock(int $id,string $jenis,int $jumlah,string $ket='',int $uid=0):array {
        $b=$this->getById($id); if(!$b) return ['success'=>false,'message'=>'Barang tidak ditemukan.'];
        $lama=(int)$b['stok']; $baru=$jenis==='masuk'?$lama+$jumlah:$lama-$jumlah;
        if($baru<0) return ['success'=>false,'message'=>'Stok tidak mencukupi. Stok saat ini: '.$lama];
        $this->db->execute("UPDATE barang SET stok=?,updated_at=NOW() WHERE id=?",[$baru,$id]);
        $this->addHistory($id,$uid,$jenis,$jumlah,$lama,$baru,$ket);
        return ['success'=>true,'message'=>"Stok berhasil diperbarui. Stok baru: {$baru}"];
    }
    public function addHistory(int $bid,?int $uid,string $jenis,int $jumlah,int $seb,int $ses,string $ket=''):void {
        $this->db->execute("INSERT INTO stock_history(barang_id,user_id,jenis,jumlah,stok_sebelum,stok_sesudah,keterangan)VALUES(?,?,?,?,?,?,?)",[$bid,$uid?:null,$jenis,$jumlah,$seb,$ses,$ket]);
    }
    private function generateSku(?int $katId=null):string {
        $kode='GEN';
        if($katId){ $k=$this->db->fetchOne("SELECT nama FROM kategori WHERE id=?",[$katId]);if($k) $kode=strtoupper(substr(preg_replace('/[^A-Za-z]/','',($k['nama']??'')),0,3));}
        $pre='BRG-'.$kode.'-'.date('ym');
        $last=$this->db->fetchOne("SELECT sku FROM barang WHERE sku LIKE ? ORDER BY id DESC LIMIT 1",[$pre.'%']);
        $seq=1; if($last){$p=explode('-',$last['sku']);$seq=(int)end($p)+1;}
        return $pre.'-'.str_pad($seq,4,'0',STR_PAD_LEFT);
    }
    private function skuExists(string $sku,int $excId=0):bool { return !empty($this->db->fetchOne("SELECT id FROM barang WHERE sku=? AND id!=?",[$sku,$excId])); }

    public function getTotalBarang():int { $r=$this->db->fetchOne("SELECT COUNT(*) AS t FROM barang");return(int)($r['t']??0); }
    public function getStokRendahCount():int { $r=$this->db->fetchOne("SELECT COUNT(*) AS t FROM barang WHERE stok<=stok_minimum");return(int)($r['t']??0); }
    public function getTotalNilaiStok():float { $r=$this->db->fetchOne("SELECT COALESCE(SUM(harga*stok),0) AS t FROM barang");return(float)($r['t']??0); }
    public function getBarangStokRendah(int $lim=10):array { return $this->db->fetchAll("SELECT b.*,k.nama AS kategori_nama FROM barang b LEFT JOIN kategori k ON b.kategori_id=k.id WHERE b.stok<=b.stok_minimum ORDER BY b.stok ASC LIMIT ?",[$lim]); }
    public function getStokPerKategori():array { return $this->db->fetchAll("SELECT COALESCE(k.nama,'Tanpa Kategori') AS kategori,SUM(b.stok) AS total_stok,COUNT(b.id) AS jumlah_barang FROM barang b LEFT JOIN kategori k ON b.kategori_id=k.id GROUP BY k.id,k.nama ORDER BY total_stok DESC"); }
    public function getRecentHistory(int $lim=15):array { return $this->db->fetchAll("SELECT sh.*,b.nama AS barang_nama,b.sku,u.nama AS user_nama FROM stock_history sh LEFT JOIN barang b ON sh.barang_id=b.id LEFT JOIN users u ON sh.user_id=u.id ORDER BY sh.created_at DESC LIMIT ?",[$lim]); }
    /** Direct DB execute passthrough for external use */
    public function execute(string $sql, array $params=[]): int {
        return $this->db->execute($sql, $params);
    }
}
