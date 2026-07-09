<?php
class Database {
    private static ?Database $instance = null;
    private PDO $pdo;
    private function __construct() {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        $opts = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
        try { $this->pdo = new PDO($dsn,DB_USER,DB_PASS,$opts); }
        catch(PDOException $e){ die('<div style="font-family:sans-serif;padding:40px;text-align:center;background:#fff0f0"><h2>⚠️ Koneksi Database Gagal</h2><p>Pastikan MySQL berjalan & konfigurasi <b>config.php</b> sudah benar.</p><code>'.htmlspecialchars($e->getMessage()).'</code></div>'); }
    }
    public static function getInstance():self { if(!self::$instance) self::$instance=new self(); return self::$instance; }
    public function getConnection():PDO { return $this->pdo; }
    public function fetchAll(string $sql,array $p=[]):array { $s=$this->pdo->prepare($sql);$s->execute($p);return $s->fetchAll(); }
    public function fetchOne(string $sql,array $p=[]):?array { $s=$this->pdo->prepare($sql);$s->execute($p);$r=$s->fetch();return $r?:null; }
    public function execute(string $sql,array $p=[]):int { $s=$this->pdo->prepare($sql);$s->execute($p);return $s->rowCount(); }
    public function lastInsertId():string { return $this->pdo->lastInsertId(); }
    private function __clone(){}
}
