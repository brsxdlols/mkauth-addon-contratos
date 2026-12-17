<?php
require_once __DIR__.'/installation_selection.php';
ini_set('display_errors','0');
function contratos_public_start() {
    if (session_status()===PHP_SESSION_ACTIVE && session_name()==='MKA_CONTRATOS_PUBLIC') return;
    if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
    ini_set('session.use_strict_mode','1');
    session_name('MKA_CONTRATOS_PUBLIC');
    $secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
    if(PHP_VERSION_ID>=70300)session_set_cookie_params(array('lifetime'=>0,'path'=>'/admin/addons/contratos/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax'));
    else session_set_cookie_params(0,'/admin/addons/contratos/; SameSite=Lax','',$secure,true);
    if(!session_start())throw new RuntimeException('Public session unavailable');
    if(empty($_SESSION['contratos_public_csrf']))$_SESSION['contratos_public_csrf']=bin2hex(random_bytes(32));
    foreach(($_SESSION['contratos_public_grants']??array())as$key=>$grant)if((int)($grant['expira']??0)<time())unset($_SESSION['contratos_public_grants'][$key]);
}
function contratos_public_csrf_check($token) {
    contratos_public_start();
    if(!is_string($token)||!hash_equals((string)$_SESSION['contratos_public_csrf'],$token))throw new DomainException('Sessão expirada. Consulte novamente.',403);
}
function contratos_public_grant($row) {
    contratos_public_start();$token=bin2hex(random_bytes(32));
    if(count($_SESSION['contratos_public_grants']??array())>=30)throw new DomainException('Conclua uma seleção antes de tentar novamente.',429);
    $_SESSION['contratos_public_grants'][$token]=array('id'=>(int)$row['id'],'uuid'=>$row['uuid_cliente'],'cpf'=>contratos_document_digits($row['cpf_cnpj']),'login'=>$row['login'],'modelo'=>$row['contrato'],'modelo_hash'=>hash('sha256',(string)$row['modelo_texto']),'expira'=>time()+3600);
    $_SESSION['contratos_public_selected']=$token;return $token;
}
function contratos_public_authorization($token) {
    contratos_public_start();
    if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new DomainException('Selecione novamente a instalação.',403);
    $grant=$_SESSION['contratos_public_grants'][$token]??null;
    if(!is_array($grant)||(int)($grant['expira']??0)<time())throw new DomainException('Seleção expirada. Consulte novamente.',403);
    return $grant;
}
function contratos_public_selected_row($db,$token,$base) {
    $grant=contratos_public_authorization($token);
    $row=contratos_select_installation(contratos_installations($db,$grant['cpf']),$grant['id'],$grant['uuid'],$base);
    if(!contratos_grant_matches($grant,$row))throw new DomainException('Cadastro ou modelo alterado. Consulte novamente.',409);
    return $row;
}
function contratos_public_error($error,$json=false) {
    $code=$error instanceof DomainException && in_array($error->getCode(),array(400,403,405,409,413,415,422,429),true)?$error->getCode():503;
    if($code===503)error_log('[contratos] public failure: '.get_class($error));
    $message=$code===503?'Serviço de contratos temporariamente indisponível. Tente novamente.':$error->getMessage();
    http_response_code($code);header('Cache-Control: no-store');
    if($json){header('Content-Type: application/json; charset=utf-8');echo json_encode(array('status'=>'error','message'=>$message));}
    else echo '<!doctype html><meta charset="utf-8"><title>Contrato Digital</title><p>'.htmlspecialchars($message,ENT_QUOTES,'UTF-8').'</p><p><a href="login.php">Consultar novamente</a></p>';
    exit;
}
