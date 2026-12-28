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
    $contactException=(int)($_SESSION['contratos_contact_proof']['exception']??0);
    if(!hash_equals($uuid,(string)($_POST['uuid']??($_GET['uuid']??''))))throw new DomainException('Cadastro diferente do selecionado.',403);
    require_once __DIR__.'/functions/selfie_policy.php';
    $selfieProof=contratos_selfie_proof($token,$_POST['selfie_proof']??'');
    $selfieData=$_POST['selfie_data']??'';
    if(!is_string($selfieData)||strlen($selfieData)>2800000||!preg_match('/^data:image\/(?:jpeg|png);base64,([A-Za-z0-9+\/=]+)$/D',$selfieData,$selfieMatch))throw new DomainException('A selfie não foi enviada. Tire uma nova foto.',422);
    $selfieBytes=base64_decode($selfieMatch[1],true);
    if($selfieBytes===false||!hash_equals($selfieProof['hash'],hash('sha256',$selfieBytes)))throw new DomainException('A foto mudou. Valide novamente a selfie.',422);
    if($selfieProof['exception']&&contratos_selfie_exception($conecta,$uuid)!==$selfieProof['exception'])throw new DomainException('A liberação da foto expirou. Fale com o provedor.',422);
    session_write_close();
    $file=$_FILES['arquivo']??null;
    if(!is_array($file)||(int)($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']))throw new DomainException('O envio do PDF falhou ou excedeu o limite do servidor. Tente novamente.',422);
    require_once __DIR__.'/functions/document_upload.php';
    require_once __DIR__.'/functions/contract_history.php';
    // Preserve the existing term only for NEW signatures, never recalculate old documents.
    require_once __DIR__.'/functions/signature_completion.php';
    $photoException=(int)$selfieProof['exception'];
    $saved=contratos_store_signed_pdf($file['tmp_name'],(int)$file['size'],$uuid,CONTRATOS_DIR,
        function() use ($conecta,$client,$uuid,$photoException,$contactException) {
            try {
                return contratos_finish_signature($conecta,$uuid,$client['login'],$contactException,$photoException,date('Y-m-d'));
            } catch (Throwable $error) {
                error_log('[contratos] assinatura pendente '.json_encode(array('uuid'=>$uuid,'contact'=>$contactException,'selfie'=>$photoException,'error'=>get_class($error))));
                require_once __DIR__.'/functions/contract_catalog.php';
                contratos_catalog_invalidate();
                throw new DomainException('PDF preservado. O provedor precisa conferir o registro da assinatura. Não reenvie o documento.',409);
            }
        },null,array('contact'=>$contactException,'selfie'=>$photoException));
    require_once __DIR__.'/functions/contract_catalog.php';contratos_catalog_invalidate();
    contratos_public_start();unset($_SESSION['contratos_public_grants'][$token],$_SESSION['contratos_selfie_proofs'][$token]);$_SESSION['contrato_assinado']=true;session_write_close();
    http_response_code(201);echo json_encode(array('status'=>'success','message'=>'PDF recebido e histórico registrado.','size'=>$saved['size']));
    if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
    try {require_once __DIR__.'/send_sms.php';send_sms('*'.$client['nome'].'* já assinou o contrato!');}catch(Throwable $error){error_log('[contratos] notification failure: '.get_class($error));}
}catch(Throwable $error){contratos_public_error($error,true);}
