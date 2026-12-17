<?php
require __DIR__.'/../addons/contratos/functions/contract_catalog.php';
$rows=array();
foreach(array('2026-12-01','2026-12-15','2026-12-31','2027-01-01','9999-12-31')as$i=>$end){$rows[]=array('uuid_cliente'=>'sample-'.$i,'nome_cliente'=>'Synthetic','login'=>'sample','cpf_cnpj'=>'00000000000','cadastro_id'=>$i,'status_key'=>$i===4?'missing':'active','sort_end'=>$end,'data_expiracao_formatada'=>$i===4?'--':date('d/m/Y',strtotime($end)));}
function verifyRange($rows,$request,$expected){$page=contratos_catalog_page($rows,$request);if($page['total']!==$expected)throw new RuntimeException('Expiry range count failed');return $page;}
verifyRange($rows,array(),5);
$range=verifyRange($rows,array('vencimento_de'=>'2026-12-01','vencimento_ate'=>'2026-12-31'),3);
if($range['date_from']!=='2026-12-01'||$range['date_to']!=='2026-12-31')throw new RuntimeException('Range not retained');
verifyRange($rows,array('vencimento_de'=>'2026-12-15','vencimento_ate'=>'2026-12-15'),1);
verifyRange($rows,array('vencimento_de'=>'2027-01-01'),1);
verifyRange($rows,array('vencimento_ate'=>'2026-12-15'),2);
verifyRange($rows,array('vencimento_de'=>'2026-12-01','filtro'=>'missing'),0);
verifyRange($rows,array('vencimento_de'=>'2026-12-01','busca'=>'not found'),0);
if(contratos_catalog_date('2028-02-29')!=='2028-02-29')throw new RuntimeException('Leap date failed');
foreach(array(array('vencimento_de'=>'2026-02-29'),array('vencimento_de'=>'2026-13-01'),array('vencimento_de'=>array()),array('vencimento_de'=>'2027-01-01','vencimento_ate'=>'2026-12-01'))as$request){try{contratos_catalog_page($rows,$request);throw new RuntimeException('Invalid range accepted');}catch(DomainException$error){if($error->getCode()!==422)throw $error;}}
$many=array_fill(0,70,$rows[0]);$one=contratos_catalog_page($many,array('vencimento_ate'=>'2026-12-01','pagina'=>2,'por_pagina'=>25));
if($one['total']!==70||count($one['rows'])!==25||$one['page']!==2)throw new RuntimeException('Range pagination failed');
echo "PASS inclusive expiry range, single bounds, undated exclusion, combined filters, real date validation and pagination\n";
