<?php
ini_set('display_errors','0');
if(!defined('CONTRATOS_DIR'))require_once dirname(__DIR__).'/config.php';
require_once __DIR__.'/installation_selection.php';
require_once __DIR__.'/assets.php';
require_once __DIR__.'/contact_verification.php';
require_once __DIR__.'/contact_exception.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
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
    foreach(($_SESSION['contratos_selfie_proofs']??array())as$key=>$proof)if((int)($proof['expires']??0)<time())unset($_SESSION['contratos_selfie_proofs'][$key]);
}
function contratos_public_csrf_check($token) {
    contratos_public_start();
    if(!is_string($token)||!hash_equals((string)$_SESSION['contratos_public_csrf'],$token))throw new DomainException('Sessão expirada. Consulte novamente.',403);
}
function contratos_public_set_document($value) {
    contratos_public_start();
    $document=contratos_document_digits($value);
    if($document==='')throw new DomainException('Informe um CPF ou CNPJ válido.',400);
    if(!hash_equals((string)($_SESSION['contratos_public_document']??''),$document)){
        if(!session_regenerate_id(true))throw new RuntimeException('Public session renewal failed');
        unset($_SESSION['contratos_public_grants'],$_SESSION['contratos_public_selected'],$_SESSION['contrato_assinado'],$_SESSION['contratos_public_auto_consult'],$_SESSION['contratos_public_prefill'],$_SESSION['contratos_contact_proof'],$_SESSION['contratos_contact_challenge'],$_SESSION['contratos_contact_request_saved'],$_SESSION['contratos_selfie_proofs'],$_SESSION['contratos_selfie_failures']);
        $_SESSION['contratos_public_csrf']=bin2hex(random_bytes(32));
    }
    $_SESSION['contratos_public_document']=$document;
    return $document;
}
function contratos_public_query_limit() {
    contratos_public_start();$now=time();$attempts=array_values(array_filter($_SESSION['contratos_public_queries']??array(),function($time)use($now){return is_int($time)&&$time>$now-60;}));
    if(count($attempts)>=12)throw new DomainException('Muitas consultas em pouco tempo. Aguarde um minuto e tente novamente.',429);
    $attempts[]=$now;$_SESSION['contratos_public_queries']=$attempts;
}
function contratos_public_masked_document($value) {
    $document=contratos_document_digits($value);
    if($document==='')return '';
    return (strlen($document)===11?'CPF consultado: ***.***.***-':'CNPJ consultado: **.***.***/****-').substr($document,-2);
}
function contratos_public_first_name($name) {
    $parts=preg_split('/\s+/u',trim((string)$name),-1,PREG_SPLIT_NO_EMPTY);
    return $parts?$parts[0]:'';
}
function contratos_public_grant($row) {
    contratos_public_start();$token=bin2hex(random_bytes(32));
    $proof=$_SESSION['contratos_contact_proof']??array();
    if(($proof['expires']??0)<time()||($proof['document']??'')!==contratos_document_digits($row['cpf_cnpj']))throw new DomainException('Confirme o contato cadastrado.',403);
    if(!empty($proof['exception'])&&($proof['uuid']??'')!==$row['uuid_cliente'])throw new DomainException('Liberação válida somente para o cadastro escolhido.',403);
    if(count($_SESSION['contratos_public_grants']??array())>=30)throw new DomainException('Conclua uma seleção antes de tentar novamente.',429);
    $_SESSION['contratos_public_grants'][$token]=array('id'=>(int)$row['id'],'uuid'=>$row['uuid_cliente'],'cpf'=>contratos_document_digits($row['cpf_cnpj']),'login'=>$row['login'],'modelo'=>$row['contrato'],'modelo_hash'=>hash('sha256',(string)$row['modelo_texto']),'expira'=>time()+3600);
    $_SESSION['contratos_public_selected']=$token;return $token;
}
function contratos_public_authorization($token) {
    contratos_public_start();
    $proof=$_SESSION['contratos_contact_proof']??array();
    if(($proof['expires']??0)<time()||!hash_equals((string)($proof['document']??''),(string)($_SESSION['contratos_public_document']??'')))throw new DomainException('Confirme novamente o contato cadastrado.',403);
    if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new DomainException('Selecione novamente a instalação.',403);
    $grant=$_SESSION['contratos_public_grants'][$token]??null;
    if(!is_array($grant)||(int)($grant['expira']??0)<time())throw new DomainException('Seleção expirada. Consulte novamente.',403);
    if(!hash_equals((string)$grant['cpf'],(string)($_SESSION['contratos_public_document']??'')))throw new DomainException('O documento consultado mudou. Selecione novamente o contrato.',403);
    if(!empty($proof['exception'])&&($proof['uuid']??'')!==$grant['uuid'])throw new DomainException('Liberação válida somente para o cadastro escolhido.',403);
    return $grant;
}
function contratos_public_selected_row($db,$token,$base) {
    $grant=contratos_public_authorization($token);
    $rows=contratos_contact_rows($db,$grant['cpf']);contratos_contact_require($rows,$db);
    $row=contratos_select_installation($rows,$grant['id'],$grant['uuid'],$base);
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
