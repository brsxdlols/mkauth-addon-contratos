<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require __DIR__.'/database/conexao.php';
$uuid=(string)($_GET['uuid']??'');contratos_admin_assert_client($conecta,$uuid);
$id=(int)($_GET['id']??0);
$stmt=$conecta->prepare('SELECT storage_name,mime FROM dashboard_am_contract_attachment WHERE id=? AND uuid_cliente=?');
if(!$stmt)throw new RuntimeException('Legacy document unavailable');
$stmt->bind_param('is',$id,$uuid);$stmt->execute();$result=$stmt->get_result();
if($result->num_rows!==1){http_response_code(404);exit('Documento não encontrado.');}
$row=$result->fetch_assoc();$stmt->close();
if(!preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/D',(string)$row['storage_name'],$match)){http_response_code(404);exit;}
$file=dirname(__DIR__,3).'/contract-uploads/'.$row['storage_name'];
if(is_link($file)||!is_file($file)){http_response_code(404);exit('Documento não encontrado.');}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$types=array('pdf'=>'application/pdf','jpg'=>'image/jpeg','png'=>'image/png');
header('Content-Type: '.$types[$match[1]]);header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="contrato-legado-'.$id.'.'.$match[1].'"');header('Content-Length: '.filesize($file));
readfile($file);
