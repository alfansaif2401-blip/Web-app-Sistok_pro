<?php
class Auth {
    private Database $db;
    const ROLE_SUPER_ADMIN  = 'super_admin';
    const ROLE_STAFF_GUDANG = 'staff_gudang';
    const ROLE_MANAGER      = 'manager';
    const ROLE_LABELS = ['super_admin'=>'Super Admin','staff_gudang'=>'Staff Gudang','manager'=>'Manager'];
    const ROLE_BADGES = ['super_admin'=>'danger','staff_gudang'=>'primary','manager'=>'success'];

    public function __construct() { $this->db = Database::getInstance(); }

    public function login(string $u, string $p): array {
        $u = trim($u);
        if (!$u || !$p) return ['success'=>false,'message'=>'Username dan password wajib diisi.'];
        if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts']>=5) {
            if(time() < ($_SESSION['login_lock']??0)) return ['success'=>false,'message'=>'Terlalu banyak percobaan. Coba lagi dalam '.ceil((($_SESSION['login_lock'])-time())/60).' menit.'];
            else unset($_SESSION['login_attempts'],$_SESSION['login_lock']);
        }
        $user = $this->db->fetchOne("SELECT * FROM users WHERE username=? AND is_active=1 LIMIT 1",[$u]);
        if (!$user || !password_verify($p,$user['password'])) {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts']??0)+1;
            if(($_SESSION['login_attempts']??0)>=5) $_SESSION['login_lock']=time()+900;
            return ['success'=>false,'message'=>'Username atau password salah.'];
        }
        session_regenerate_id(true);
        unset($_SESSION['login_attempts'],$_SESSION['login_lock']);
        $_SESSION['user_id']=$user['id'];$_SESSION['user_nama']=$user['nama'];
        $_SESSION['user_uname']=$user['username'];$_SESSION['user_role']=$user['role'];
        $_SESSION['user_email']=$user['email'];$_SESSION['logged_in']=true;
        $this->db->execute("UPDATE users SET last_login=NOW() WHERE id=?",[$user['id']]);
        return ['success'=>true,'message'=>'Login berhasil!'];
    }
    public static function logout():void {
        // Pastikan session benar-benar mati dan cookie ikut dibersihkan.
        $params = session_get_cookie_params();
        $name = session_name();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            setcookie($name, '', time()-3600, $params['path'] ?? '/', $params['domain'] ?? '', $params['secure'] ?? false, $params['httponly'] ?? true);
        }
        session_destroy();

        header('Location: '.BASE_URL.'/login.php?logout=1');
        exit;
    }

    public static function check():void {
        if(empty($_SESSION['logged_in'])) { header('Location: '.BASE_URL.'/login.php'); exit; }

        // Debug minimal jika role tidak sesuai/masih kosong.
        // Tidak mengubah UI, hanya membantu tracing di error_log.
        $role = $_SESSION['user_role'] ?? '';
        if($role === '' || !in_array($role, [self::ROLE_SUPER_ADMIN, self::ROLE_STAFF_GUDANG, self::ROLE_MANAGER], true)){
            error_log('[SISTOK_AUTH] Invalid or missing role in session. user_id='.(int)($_SESSION['user_id']??0).' role='.(string)$role);
        }
    }

    public static function hasValidRoleInSession(): bool {
        $role = $_SESSION['user_role'] ?? '';
        return in_array($role, [self::ROLE_SUPER_ADMIN, self::ROLE_STAFF_GUDANG, self::ROLE_MANAGER], true);
    }

    public static function requireRole($roles):void {
        self::check();
        $roles=(array)$roles;
        if(!in_array($_SESSION['user_role'],$roles,true)){ http_response_code(403);include ROOT_PATH.'/includes/403.php';exit; }
    }
    public static function hasRole(string $r):bool { return ($_SESSION['user_role']??'')===$r; }
    public static function hasAnyRole(array $r):bool { return in_array($_SESSION['user_role']??'',$r,true); }
    public static function user():array { return ['id'=>$_SESSION['user_id']??0,'nama'=>$_SESSION['user_nama']??'','username'=>$_SESSION['user_uname']??'','role'=>$_SESSION['user_role']??'','email'=>$_SESSION['user_email']??'']; }
    public static function getRoleLabel(string $r):string { return self::ROLE_LABELS[$r]??$r; }
    public static function getRoleBadge(string $r):string { return self::ROLE_BADGES[$r]??'secondary'; }
    public static function generateCsrfToken():string { if(empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }
    public static function verifyCsrf(string $t):bool { return isset($_SESSION['csrf_token'])&&hash_equals($_SESSION['csrf_token'],$t); }
    public static function getInitials(string $n):string { $w=explode(' ',trim($n));$i='';foreach(array_slice($w,0,2) as $v) $i.=strtoupper(mb_substr($v,0,1));return $i?:'U'; }
}
