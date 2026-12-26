<?php
require_once __DIR__.'/functions/public_access.php';
try{
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
    contratos_public_csrf_check($_POST['csrf']??'');
    $cpf=(string)($_SESSION['contratos_public_document']??'');
    $id=filter_var($_POST['cliente_id']??null,FILTER_VALIDATE_INT);
    if(!$id||$id<1||$cpf==='')throw new DomainException('Seleção inválida.',400);
    require __DIR__.'/database/conexao.php';
    $rows=contratos_contact_rows($conecta,$cpf);contratos_contact_require($rows,$conecta);
    $row=contratos_select_installation($rows,$id,null,CONTRATOS_DIR);
    contratos_public_grant($row);session_write_close();
    header('Location: boas_vindas.php',true,303);exit;
}catch(Throwable $error){contratos_public_error($error);}
