<?php
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');ignore_user_abort(true);
require_once __DIR__.'/functions/public_access.php';
try {
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');exit(json_encode(array('status'=>'error','message'=>'Método não permitido.')));}
    contratos_public_csrf_check($_POST['csrf']??'');
    $token=(string)($_POST['bf_selecao']??'');
    contratos_public_authorization($token);
    require __DIR__.'/database/conexao.php';
    $client=contratos_public_selected_row($conecta,$token,CONTRATOS_DIR);
    $uuid=(string)$client['uuid_cliente'];
    if(!hash_equals($uuid,(string)($_POST['uuid']??($_GET['uuid']??''))))throw new DomainException('Cadastro diferente do selecionado.',403);
    session_write_close();
    $file=$_FILES['arquivo']??null;
    if(!is_array($file)||(int)($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']))throw new DomainException('O envio do PDF falhou ou excedeu o limite do servidor. Tente novamente.',422);
    require_once __DIR__.'/functions/document_upload.php';
    require_once __DIR__.'/functions/contract_history.php';
    // Preserve the existing term only for NEW signatures, never recalculate old documents.
    $saved=contratos_store_signed_pdf($file['tmp_name'],(int)$file['size'],$uuid,CONTRATOS_DIR,function()use($conecta,$client,$uuid){return contratos_save_history($conecta,$uuid,$client['login'],12,'assinatura digital',date('Y-m-d'),'PDF assinado e recebido pelo addon.');});
    require_once __DIR__.'/functions/contract_catalog.php';contratos_catalog_invalidate();
    contratos_public_start();unset($_SESSION['contratos_public_grants'][$token]);$_SESSION['contrato_assinado']=true;session_write_close();
    http_response_code(201);echo json_encode(array('status'=>'success','message'=>'PDF recebido e histórico registrado.','size'=>$saved['size']));
    if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
    try {require_once __DIR__.'/send_sms.php';send_sms('*'.$client['nome'].'* já assinou o contrato!');}catch(Throwable $error){error_log('[contratos] notification failure: '.get_class($error));}
}catch(Throwable $error){contratos_public_error($error,true);}
