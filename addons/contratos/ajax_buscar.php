<?php
define('MKA_ADMIN_JSON_REQUEST',true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
try {
    require_once __DIR__.'/functions/admin_access.php';
    contratos_admin_bootstrap();
    require_once __DIR__.'/database/conexao.php';
    require_once __DIR__.'/functions/contract_catalog.php';
    $groups=contratos_admin_scope($conecta);
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    echo json_encode(contratos_catalog_page(contratos_catalog_load($conecta,CONTRATOS_DIR,$groups),$_GET),JSON_UNESCAPED_UNICODE|(defined('JSON_INVALID_UTF8_SUBSTITUTE')?JSON_INVALID_UTF8_SUBSTITUTE:0));
} catch(Throwable $error) {
    $status=$error instanceof DomainException&&in_array($error->getCode(),array(403,422),true)?$error->getCode():503;
    error_log('[contratos] catalogue failure: '.get_class($error));
    http_response_code($status);echo json_encode(array('error'=>$status===422?$error->getMessage():'Não foi possível consultar os contratos. Tente novamente.'));
}
