<?php
require_once __DIR__.'/contract_catalog.php';
require_once __DIR__.'/legacy_suite_documents.php';

function contratos_selection_status($row,$documents,$attachment,$history,$legacy=null) {
    $existing=$documents||!empty($row['legacy_document']);
    if(!$existing)return array('tone'=>'waiting','label'=>'Não assinado','detail'=>'A assinatura deste contrato ainda não foi realizada.');
    $item=contratos_catalog_row($row,$attachment,$history,CONTRATOS_DIR);
    if(!$documents&&$legacy){
        $end=!empty($legacy['end_date'])?$legacy['end_date']:null;
        $key=$end?contratos_temporal_status($end,60)['key']:'attached';
        $date=$end?date('d/m/Y',strtotime($end)):'--';
    }elseif($item['fonte_vigencia']==='pdf'){
        // File presence alone does not prove signature or an agreed expiry date.
        return array('tone'=>'document','label'=>'Documento cadastrado','detail'=>'Assinatura e vigência não confirmadas no histórico. Consulte o provedor.');
    }else{$key=$item['status_key'];$date=$item['data_expiracao_formatada'];}
    if($key==='expired')return array('tone'=>'expired','label'=>'Contrato vencido','detail'=>'Vigência encerrada em '.$date.'.');
    if($key==='warning')return array('tone'=>'warning','label'=>'Contrato a vencer','detail'=>'Vigente até '.$date.'.');
    if($key==='active')return array('tone'=>'active','label'=>'Contrato ativo','detail'=>'Vigente até '.$date.'.');
    return array('tone'=>'document','label'=>'Documento cadastrado','detail'=>'Vencimento não informado. Consulte o provedor.');
}

function contratos_selection_statuses($db,$rows,$base) {
    $statuses=array();$legacy=contratos_legacy_documents($db);
    foreach($rows as$row){
        $uuid=(string)$row['uuid_cliente'];$documents=contratos_existing_documents($base,$uuid);$attachment=null;$history=null;
        if($documents){
            foreach(array('attachment'=>'SELECT filename,start_date,end_date FROM sis_contrato_anexo WHERE uuid_cliente=? LIMIT 1','history'=>'SELECT start_date,end_date FROM sis_contrato_historico WHERE uuid_cliente=? ORDER BY end_date DESC,id DESC LIMIT 1')as$type=>$sql){
                $stmt=$db->prepare($sql);if(!$stmt)throw new RuntimeException('Contract status unavailable');
                $stmt->bind_param('s',$uuid);if(!$stmt->execute())throw new RuntimeException('Contract status unavailable');
                $result=$stmt->get_result();$value=$result->fetch_assoc();$stmt->close();
                if($type==='attachment')$attachment=$value;else $history=$value;
            }
        }
        $statuses[$uuid]=contratos_selection_status($row,$documents,$attachment,$history,$legacy[$uuid]??null);
    }
    return $statuses;
}
