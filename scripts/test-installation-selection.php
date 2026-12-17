<?php
require __DIR__.'/../addons/contratos/functions/installation_selection.php';
require __DIR__.'/../addons/contratos/functions/contract_catalog.php';
$root=sys_get_temp_dir().'/contracts-selection-'.bin2hex(random_bytes(8));mkdir($root,0700);
function check($condition,$label){if(!$condition)throw new RuntimeException($label);}
function fixture($id){return array('id'=>$id,'uuid_cliente'=>'installation-'.$id,'cpf_cnpj'=>'123.456.789-01','nome'=>'Fixture '.$id,'login'=>'fixture-'.$id,'cli_ativado'=>'s','contrato'=>'22','modelo_ativo'=>'sim','modelo_texto'=>'<p>Complete contract model</p>','grupo'=>'test');}
try {
 for($n=1;$n<=7;$n++){
  $rows=array();for($i=1;$i<=$n;$i++)$rows[]=fixture($i);
  foreach($rows as$row)check(contratos_select_installation($rows,$row['id'],$row['uuid_cliente'],$root)['id']===$row['id'],'Exact installation among '.$n);
  if($n>1){try{contratos_select_installation($rows,null,null,$root);throw new RuntimeException('Ambiguity accepted');}catch(DomainException $error){check($error->getCode()===409,'Ambiguous status');}}
 }
 $invalid=fixture(8319);$invalid['login']='';$valid=fixture(9734);check(contratos_select_installation(array($invalid,$valid),9734,null,$root)['id']===9734,'Invalid registration must not block valid sibling');
 $inactive=fixture(1512);$inactive['cli_ativado']='n';$inactive['bloqueado']='sim';$inactive['contrato']='0';$valid=fixture(4686);
 check(contratos_select_installation(array($inactive,$valid),4686,null,$root)['id']===4686,'Inactive sibling isolation');
 check(contratos_installation_reason($inactive,array())==='inactive','Inactive signature refusal');
 foreach(array('','<p> </p>','&nbsp;') as $text){$bad=fixture(2);$bad['modelo_texto']=$text;check(contratos_installation_reason($bad,array())==='invalid_model','Missing/blank model');}
 foreach(array('pdf','jpg','png','JPEG','PDF')as$extension){$row=fixture(3);$directory=$root.'/'.$row['uuid_cliente'];if(!is_dir($directory))mkdir($directory);$file=$directory.'/contrato_old.'.$extension;file_put_contents($file,'original');check(contratos_installation_reason($row,contratos_existing_documents($root,$row['uuid_cliente']))==='existing_document','Existing '.$extension.' protected');unlink($file);}
 $row=fixture(4);$grant=array('id'=>4,'uuid'=>$row['uuid_cliente'],'cpf'=>'12345678901','login'=>$row['login'],'modelo'=>'22','modelo_hash'=>hash('sha256',$row['modelo_texto']),'expira'=>time()+60);
 check(contratos_grant_matches($grant,$row),'Valid grant');
 foreach(array('id','uuid','cpf','login','modelo','modelo_hash')as$key){$bad=$grant;$bad[$key]='different';check(!contratos_grant_matches($bad,$row),'Grant binding '.$key);}
 $bad=$grant;$bad['expira']=time()-1;check(!contratos_grant_matches($bad,$row),'Expired grant');
 check(contratos_document_digits('12.345.678/0001-90')==='12345678000190','CNPJ normalization');
 check(!contratos_uuid_valid('../other')&&!contratos_uuid_valid('other/path'),'Traversal rejected');
 $rows=array();for($i=1;$i<=500;$i++)$rows[]=array('uuid_cliente'=>'installation-'.$i,'nome_cliente'=>'Fixture '.$i,'login'=>'fixture-'.$i,'cpf_cnpj'=>$i===321?'123.456.789-01':'99999999999','cadastro_id'=>$i,'status_key'=>$i%2?'active':'missing');
 $seen=array();for($page=1;$page<=20;$page++){$data=contratos_catalog_page($rows,array('pagina'=>$page));check(count($data['rows'])===25,'Bounded response');foreach($data['rows']as$item)$seen[]=$item['cadastro_id'];}
 check(count(array_unique($seen))===500,'No lost/duplicate pagination rows');
 check(contratos_catalog_page($rows,array('busca'=>'12345678901'))['total']===1,'Unmasked CPF search');
 check(contratos_catalog_page($rows,array('busca'=>'123.456.789-01'))['total']===1,'Masked CPF search');
 check(contratos_catalog_page($rows,array('client'=>'installation-321'))['rows'][0]['cadastro_id']===321,'Focused shortcut');
 check(contratos_catalog_page($rows,array('filtro'=>'active'))['total']===250,'Status filter before pagination');
 check(count(contratos_catalog_page($rows,array('por_pagina'=>999999))['rows'])===25,'Page-size bound');
 $client=fixture(5);$directory=$root.'/'.$client['uuid_cliente'];mkdir($directory);$file=$directory.'/contrato_old.pdf';file_put_contents($file,'legacy');touch($file,strtotime('2020-01-02'));
 $stat=filemtime($file);$hash=hash_file('sha256',$file);
 $item=contratos_catalog_row($client,null,array('start_date'=>'2022-02-03','end_date'=>'2030-02-03'),$root);
 check($item['data_expiracao_formatada']==='03/02/2030'&&$item['status_key']!=='pending','Missing current model does not invalidate stored contract');
 check(filemtime($file)===$stat&&hash_file('sha256',$file)===$hash,'Listing must not rewrite legacy document or dates');
 $item=contratos_catalog_row($client,array('filename'=>'contrato_old.pdf','start_date'=>'2019-01-01','end_date'=>null),null,$root);check($item['status_key']==='attached'&&$item['data_expiracao_formatada']==='--','Manual attachment without invented expiry');
 echo "PASS 1-7 installations, original invalid/inactive sibling regressions, all document formats, grant bindings, CPF/CNPJ search, bounded pagination and legacy dates\n";
}finally{
 foreach(glob($root.'/*')as$directory){if(is_dir($directory)){foreach(glob($directory.'/*')as$file)unlink($file);rmdir($directory);}}rmdir($root);
}
