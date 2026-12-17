<?php
// Read-only bridge: never copy documents or fabricate sis_contrato_anexo rows.
function contratos_legacy_documents($db,$includeArchived=false) {
    static $cache=array();$key=spl_object_hash($db).($includeArchived?':all':':current');
    if(isset($cache[$key]))return $cache[$key];
    $tables=array();$q=$db->query("SHOW TABLES LIKE 'dashboard_am_contract_%'");
    if(!$q)throw new RuntimeException('Legacy document discovery unavailable');
    while($row=$q->fetch_assoc())foreach($row as$name)$tables[$name]=true;
    $q->free();
    if(empty($tables['dashboard_am_contract_attachment']))return $cache[$key]=array();
    $sql='SELECT a.id,a.uuid_cliente,a.storage_name,a.mime,a.start_date,a.end_date,a.uploaded_at FROM dashboard_am_contract_attachment a';
    if(!$includeArchived&&!empty($tables['dashboard_am_contract_archive']))$sql.=" LEFT JOIN dashboard_am_contract_archive x ON x.uuid_cliente=a.uuid_cliente AND x.document_key=SHA2(CONCAT('upload:',a.id),256) WHERE x.document_key IS NULL";
    $sql.=' ORDER BY a.id DESC';$q=$db->query($sql);
    if(!$q)throw new RuntimeException('Legacy document catalogue unavailable');
    $rows=array();$base=dirname(__DIR__,4).'/contract-uploads';
    while($row=$q->fetch_assoc()){
        if(!preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/D',(string)$row['storage_name']))continue;
        $path=$base.'/'.$row['storage_name'];if(is_link($path)||!is_file($path))continue;
        if(!isset($rows[$row['uuid_cliente']]))$rows[$row['uuid_cliente']]=$row;
    }
    $q->free();return $cache[$key]=$rows;
}
