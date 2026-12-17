<?php
function contratos_admin_bootstrap() {
    global $Manifest, $LOADMYSQL;
    ini_set('display_errors','0');
    set_exception_handler(function($error){
        error_log('[contratos] administrative failure: '.get_class($error));
        $code=$error instanceof DomainException&&in_array($error->getCode(),array(400,403,404,409,422),true)?$error->getCode():503;
        http_response_code($code);header('Cache-Control: no-store');
        echo '<meta charset="utf-8"><p>Não foi possível concluir esta operação. Reabra a página ou consulte o administrador.</p>';
    });
    $addon = dirname(__DIR__); $native = dirname($addon, 3).'/include/configure.php';
    if (is_file($native) && !defined('VERSAO2UPDATE')) require_once $native;
    $shared = dirname($addon).'/shared/admin_session.php';
    if (is_file($shared)) {
        require_once $shared;
        mka_admin_session_preflight(); mka_admin_session_begin_native();
        require_once $addon.'/addons.class.php';
        mka_admin_session_end_native(); mka_admin_session_verify();
    } else {
        // The native addon loader is the session authority; never guess a cookie.
        require_once $addon.'/addons.class.php';
        if (session_status() !== PHP_SESSION_ACTIVE || (empty($_SESSION['MKA_Logado']) && empty($_SESSION['mka_logado']))) {
            if(defined('MKA_ADMIN_JSON_REQUEST')&&MKA_ADMIN_JSON_REQUEST){http_response_code(401);header('Content-Type: application/json; charset=utf-8');echo '{"error":"Sessão administrativa necessária.","code":"authentication_required"}';exit;}
            header('Location: /admin/login'.(is_file(dirname($addon,2).'/login.hhvm') ? '.hhvm' : '.php'), true, 302); exit;
        }
        if (isset($_SESSION['MKA_LLogout']) && is_numeric($_SESSION['MKA_LLogout']) && time() > (int) $_SESSION['MKA_LLogout']) { http_response_code(401); exit('Sessão expirada. Entre novamente.'); }
    }
    header('Cache-Control: no-store, private');
}
function contratos_admin_scope($db) {
    $operator = (string) ($_SESSION['MKA_Usuario'] ?? ($_SESSION['MM_Usuario'] ?? ''));
    if ($operator === '') throw new DomainException('Acesso administrativo necessário.', 403);
    $permission=$db->prepare("SELECT permissao FROM sis_perm WHERE usuario=? AND nome='perm_numClientes' AND permissao='sim' LIMIT 1");
    if(!$permission)throw new RuntimeException('Native permission unavailable');
    $permission->bind_param('s',$operator);$permission->execute();$allowed=$permission->get_result()->fetch_assoc();$permission->close();
    if(!$allowed)throw new DomainException('Sem permissão para consultar clientes.',403);
    $stmt = $db->prepare('SELECT cli_grupos FROM sis_acesso WHERE login=? LIMIT 1');
    if (!$stmt) throw new RuntimeException('Operator scope unavailable');
    $stmt->bind_param('s', $operator); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) throw new DomainException('Operador sem acesso.',403);
    $groups = array_map('trim', explode(',', (string) $row['cli_grupos']));
    return trim((string) $row['cli_grupos']) === '' || in_array('full_clientes', $groups, true) ? null : $groups;
}
function contratos_admin_client_allowed($row, $groups) {
    return $groups === null || in_array((string) ($row['grupo'] ?? ''), $groups, true);
}
function contratos_admin_assert_client($db,$uuid) {
    if(!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',(string)$uuid))throw new DomainException('Cliente inválido.',400);
    $groups=contratos_admin_scope($db);
    $stmt=$db->prepare('SELECT uuid_cliente,login,nome,grupo,cli_ativado FROM sis_cliente WHERE uuid_cliente=?');
    if(!$stmt)throw new RuntimeException('Client authorization unavailable');
    $stmt->bind_param('s',$uuid);$stmt->execute();$result=$stmt->get_result();
    if($result->num_rows!==1)throw new DomainException('Cliente não encontrado.',404);
    $row=$result->fetch_assoc();$stmt->close();
    if(!contratos_admin_client_allowed($row,$groups))throw new DomainException('Cliente fora dos grupos permitidos.',403);
    return $row;
}
