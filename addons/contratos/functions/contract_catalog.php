<?php
require_once __DIR__.'/installation_selection.php';
require_once __DIR__.'/contract_history.php';

function contratos_catalog_cache_directory() {
    if (!function_exists('posix_geteuid')) return null;
    $directory = rtrim(sys_get_temp_dir(),'/').'/mka-contract-catalog-'.substr(hash('sha256',dirname(__DIR__)),0,24);
    if (is_link($directory)) return null;
    if (!is_dir($directory) && !@mkdir($directory,0700)) return null;
    $stat=@stat($directory);
    if (!$stat || $stat['uid']!==posix_geteuid() || ($stat['mode']&0777)!==0700) return null;
    return $directory;
}
function contratos_catalog_invalidate() {
    $directory=contratos_catalog_cache_directory();
    if (!$directory) return;
    foreach (glob($directory.'/*.json') as $path) if (!is_link($path) && is_file($path)) @unlink($path);
}
function contratos_catalog_trim($directory) {
    if(!$directory)return;
    $files=array();$bytes=0;
    foreach(array_slice(glob($directory.'/*.json'),0,200)as$path){
        if(is_link($path)||!is_file($path)||!preg_match('/^[a-f0-9]{64}\.json$/D',basename($path)))continue;
        $files[$path]=filemtime($path);$bytes+=filesize($path);
    }
    asort($files);$count=count($files);
    foreach($files as$path=>$modified){
        if(time()-$modified<=300&&$count<8&&$bytes<16*1024*1024)continue;
        $size=filesize($path);if(@unlink($path)){$count--;$bytes-=$size;}
    }
}
function contratos_catalog_row($client,$attachment,$history,$base) {
    $uuid=(string)$client['uuid_cliente'];$files=contratos_existing_documents($base,$uuid);
    if ($attachment && basename($attachment['filename'])===$attachment['filename']) {
        $manual=rtrim($base,'/').'/'.$uuid.'/'.$attachment['filename'];
        if (!in_array($manual,$files,true)) $attachment=null;
    } else $attachment=null;
    usort($files,function($a,$b){$cmp=(int)filemtime($b)-(int)filemtime($a);return $cmp?:strcmp($a,$b);});
    // Manual dates remain authoritative only for the document they describe.
    $file=$files?$files[0]:null;
    if ($attachment && basename((string)$file)!==$attachment['filename']) $attachment=null;
    $item=array('uuid_cliente'=>$uuid,'nome_cliente'=>$client['nome'],'login'=>$client['login'],'cpf_cnpj'=>$client['cpf_cnpj'],'cadastro_id'=>(int)$client['id'],'nome_contrato'=>$client['nome_contrato']??'', 'numero_contrato'=>$client['contrato']??'', 'anexado'=>(bool)$attachment,'caminho_arquivo'=>'','data_criacao_formatada'=>'--','data_expiracao_formatada'=>'--','tempo_restante'=>'Nenhum documento anexado','dias_restantes_total'=>0,'status_key'=>'missing','status_color'=>'#64748b','status_label'=>'SEM CONTRATO','fonte_vigencia'=>'missing','sort_end'=>'9999-12-31');
    if (!$file) return $item;
    $timestamp=(int)filemtime($file);$created=new DateTime('@'.$timestamp);$created->setTimezone(new DateTimeZone(date_default_timezone_get()));$end=clone $created;$end->modify('+1 year');$source='pdf';
    if ($attachment) {$created=new DateTime($attachment['start_date']);$end=new DateTime($attachment['end_date']?:$attachment['start_date']);$source='anexo';}
    elseif ($history && !empty($history['start_date']) && !empty($history['end_date'])) {$created=new DateTime($history['start_date']);$end=new DateTime($history['end_date']);$source='history';}
    $status=contratos_temporal_status($end,60);
    $remaining=$status['days']<0?'VENCIDO HÁ '.abs($status['days']).' DIAS':($status['days']===0?'VENCE HOJE':$status['days'].' dias');
    if ($attachment && !$attachment['end_date']) {$status=array('key'=>'attached','days'=>0,'color'=>'#7c3aed','label'=>'ANEXADO');$remaining='Vencimento não informado';}
    // Missing current model never invalidates or changes an existing signed document.
    return array_merge($item,array('caminho_arquivo'=>'/admin/arquivos/'.rawurlencode($uuid).'/'.rawurlencode(basename($file)).'?v='.$timestamp.'-'.filesize($file),'data_criacao_formatada'=>$created->format('d/m/Y'),'data_expiracao_formatada'=>$status['key']==='attached'?'--':$end->format('d/m/Y'),'tempo_restante'=>$remaining,'dias_restantes_total'=>(int)$status['days'],'status_key'=>$status['key'],'status_color'=>$status['color'],'status_label'=>$status['label'],'fonte_vigencia'=>$source,'sort_end'=>$status['key']==='attached'?'9999-12-31':$end->format('Y-m-d')));
}
function contratos_catalog_load($db,$base,$groups=null) {
    $directory=contratos_catalog_cache_directory();contratos_catalog_trim($directory);$key=hash('sha256',json_encode(array(date('Y-m-d'),$groups,realpath($base))));
    $cache=$directory?$directory.'/'.$key.'.json':null;
    if ($cache && !is_link($cache) && is_file($cache) && time()-filemtime($cache)<45 && filesize($cache)<16*1024*1024) {
        $decoded=json_decode(file_get_contents($cache),true);
        if (is_array($decoded) && ($decoded['schema']??0)===1 && is_array($decoded['rows']??null)) return $decoded['rows'];
    }
    require_once __DIR__.'/legacy_suite_documents.php';$legacy=contratos_legacy_documents($db);
    $attachments=array();$history=array();
    $q=$db->query('SELECT uuid_cliente,filename,start_date,end_date FROM sis_contrato_anexo');
    if (!$q) throw new RuntimeException('Attachment catalogue unavailable');
    while ($row=$q->fetch_assoc()) $attachments[$row['uuid_cliente']]=$row;
    $q->free();
    // One batch, no per-client history queries and no fallback to another UUID's login.
    $q=$db->query('SELECT h.uuid_cliente,h.start_date,h.end_date FROM sis_contrato_historico h LEFT JOIN sis_contrato_historico newer ON newer.uuid_cliente=h.uuid_cliente AND (newer.end_date>h.end_date OR (newer.end_date=h.end_date AND newer.id>h.id)) WHERE newer.id IS NULL');
    if (!$q) throw new RuntimeException('History catalogue unavailable');
    while ($row=$q->fetch_assoc()) $history[$row['uuid_cliente']]=$row;
    $q->free();
    $q=$db->query("SELECT c.id,c.uuid_cliente,c.nome,c.login,c.cpf_cnpj,c.grupo,c.contrato,m.nome AS nome_contrato FROM sis_cliente c LEFT JOIN sis_contrato m ON m.codigo=c.contrato WHERE c.cli_ativado='s' ORDER BY c.nome,c.id");
    if (!$q) throw new RuntimeException('Client catalogue unavailable');
    $rows=array();
    while ($client=$q->fetch_assoc()) {
        if (!contratos_uuid_valid((string)$client['uuid_cliente'])) continue;
        if ($groups!==null && !in_array((string)$client['grupo'],$groups,true)) continue;
        $uuid=$client['uuid_cliente'];$item=contratos_catalog_row($client,$attachments[$uuid]??null,$history[$uuid]??null,$base);
        if($item['caminho_arquivo']===''&&isset($legacy[$uuid])){
            $old=$legacy[$uuid];$status=!empty($old['end_date'])?contratos_temporal_status($old['end_date'],60):array('key'=>'attached','days'=>0,'color'=>'#7c3aed','label'=>'ANEXADO');
            $item=array_merge($item,array('anexado'=>true,'caminho_arquivo'=>'/admin/addons/contratos/documento_legado.php?uuid='.rawurlencode($uuid).'&id='.(int)$old['id'],'data_criacao_formatada'=>!empty($old['start_date'])?date('d/m/Y',strtotime($old['start_date'])):'--','data_expiracao_formatada'=>!empty($old['end_date'])?date('d/m/Y',strtotime($old['end_date'])):'--','status_key'=>$status['key'],'status_label'=>$status['label'],'status_color'=>$status['color'],'tempo_restante'=>!empty($old['end_date'])?$status['days'].' dias':'Vencimento não informado','dias_restantes_total'=>(int)$status['days'],'fonte_vigencia'=>'suite_legacy','sort_end'=>$old['end_date']?:'9999-12-31'));
        }
        if(is_file(dirname(__DIR__,2).'/busca_inteligente/contract_archive.php'))$item['history_url']='/admin/addons/busca_inteligente/contract_archive.php?uuid='.rawurlencode($uuid);
        $rows[]=$item;
    }
    $q->free();
    usort($rows,function($a,$b){$cmp=strcmp($a['sort_end'],$b['sort_end']);return $cmp?:strcasecmp($a['nome_cliente'],$b['nome_cliente']);});
    if ($cache) {
        $encoded=json_encode(array('schema'=>1,'rows'=>$rows));
        if (is_string($encoded) && strlen($encoded)<16*1024*1024) {
            $temporary=@tempnam($directory,'.catalog-');
            if ($temporary!==false) {if (@file_put_contents($temporary,$encoded)!==false){@chmod($temporary,0600);@rename($temporary,$cache);}if(is_file($temporary))@unlink($temporary);}
        }
    }
    return $rows;
}
function contratos_catalog_date($value) {
    if($value===null||$value==='')return '';
    if(!is_string($value)||!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$value))throw new DomainException('Informe uma data de vencimento válida.',422);
    $date=DateTime::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value)throw new DomainException('Informe uma data de vencimento válida.',422);
    return $value;
}
function contratos_catalog_page($rows,$request) {
    $from=contratos_catalog_date($request['vencimento_de']??'');$until=contratos_catalog_date($request['vencimento_ate']??'');
    if($from!==''&&$until!==''&&$from>$until)throw new DomainException('A data inicial deve ser anterior ou igual à data final.',422);
    $summary=array('all'=>count($rows),'active'=>0,'warning'=>0,'expired'=>0,'pending'=>0,'missing'=>0,'attached'=>0);
    foreach ($rows as $row) if(isset($summary[$row['status_key']]))$summary[$row['status_key']]++;
    $search=trim((string)($request['busca']??''));$digits=preg_replace('/[^0-9]/','',$search);
    $status=(string)($request['filtro']??'todos');if(!array_key_exists($status,$summary)&&$status!=='todos')$status='todos';
    $client=trim((string)($request['client']??''));$size=(int)($request['por_pagina']??25);if(!in_array($size,array(25,50,100),true))$size=25;
    $filtered=array_values(array_filter($rows,function($row)use($search,$digits,$status,$client,$from,$until){
        if($client!==''&&$row['uuid_cliente']!==$client)return false;
        if($from!==''||$until!==''){
            $end=$row['sort_end']??'';
            if($end===''||$end==='9999-12-31'||($row['data_expiracao_formatada']??'--')==='--')return false;
            if(($from!==''&&$end<$from)||($until!==''&&$end>$until))return false;
        }
        if($status!=='todos'&&$status!=='all'&&$row['status_key']!==$status)return false;
        if($search==='')return true;
        $haystack=$row['nome_cliente'].' '.$row['login'].' '.$row['cpf_cnpj'].' '.$row['cadastro_id'];
        return stripos($haystack,$search)!==false||($digits!==''&&strpos(preg_replace('/[^0-9]/','',$row['cpf_cnpj']),$digits)!==false);
    }));
    $total=count($filtered);$pages=max(1,(int)ceil($total/$size));$page=min($pages,max(1,(int)($request['pagina']??1)));
    return array('rows'=>array_slice($filtered,($page-1)*$size,$size),'total'=>$total,'pages'=>$pages,'page'=>$page,'per_page'=>$size,'summary'=>$summary,'search'=>$search,'status'=>$status,'client'=>$client,'date_from'=>$from,'date_to'=>$until);
}
