<?php
$base=sys_get_temp_dir().'/contract-presentation-'.bin2hex(random_bytes(8));mkdir($base);mkdir($base.'/sample');
define('CONTRATOS_DIR',$base);
require __DIR__.'/../addons/contratos/functions/selection_presentation.php';
function expectStatus($actual,$label,$tone){if($actual['label']!==$label||$actual['tone']!==$tone)throw new RuntimeException('Wrong contract presentation');}
$row=array('uuid_cliente'=>'sample','nome'=>'Synthetic client','login'=>'sample','cpf_cnpj'=>'00000000000','id'=>1,'legacy_document'=>false);
try{
    expectStatus(contratos_selection_status($row,array(),null,null),'Não assinado','waiting');
    $file=$base.'/sample/contrato_sample.pdf';file_put_contents($file,'synthetic document');$files=array($file);
    expectStatus(contratos_selection_status($row,$files,null,null),'Documento cadastrado','document');
    $start=date('Y-m-d',strtotime('-1 year'));
    foreach(array(array('+100 days','Contrato ativo','active'),array('+10 days','Contrato a vencer','warning'),array('-1 day','Contrato vencido','expired'))as$case){
        $end=date('Y-m-d',strtotime($case[0]));$history=array('start_date'=>$start,'end_date'=>$end);
        expectStatus(contratos_selection_status($row,$files,null,$history),$case[1],$case[2]);
    }
    expectStatus(contratos_selection_status($row,$files,array('filename'=>'contrato_sample.pdf','start_date'=>$start,'end_date'=>null),null),'Documento cadastrado','document');
    $row['legacy_document']=true;
    expectStatus(contratos_selection_status($row,array(),null,null,array('end_date'=>date('Y-m-d',strtotime('+100 days')))),'Contrato ativo','active');
    expectStatus(contratos_selection_status($row,array(),null,null,array('end_date'=>null)),'Documento cadastrado','document');
    echo "PASS selection labels and colors: unsigned, active, warning, expired, undated manual and legacy; file alone never implies signature or expiry\n";
}finally{if(isset($file)&&is_file($file))unlink($file);rmdir($base.'/sample');rmdir($base);}
