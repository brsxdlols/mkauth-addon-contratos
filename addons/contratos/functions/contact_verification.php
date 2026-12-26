<?php
// Public contact checks do not modify native subscriber records.
function contratos_contact_numbers($rows) {
    $mobile=array();$fixed=array();
    foreach($rows as$row){
        if(($row['cli_ativado']??'')!=='s')continue;
        foreach(array('celular','fone')as$field){
            foreach(preg_split('/[;,|\r\n]+/',(string)($row[$field]??''))as$value){
                $number=preg_replace('/[^0-9]/','',$value);
                if(strlen($number)>11&&substr($number,0,2)==='55')$number=substr($number,2);
                if(!in_array(strlen($number),array(10,11),true)||preg_match('/^(\d)\1+$/D',$number))continue;
                if($field==='celular')$mobile[$number]='Celular';else $fixed[$number]='Telefone';
            }
        }
    }
    return $mobile?:$fixed;
}
function contratos_contact_mask($number) {
    return '('.substr($number,0,2).') '.substr($number,2,-4).'-****';
}
function contratos_contact_schema($db) {
    $db->query("CREATE TABLE IF NOT EXISTS addon_contratos_public_limits (bucket CHAR(64) NOT NULL PRIMARY KEY, attempts INT UNSIGNED NOT NULL, started DATETIME NOT NULL, updated DATETIME NOT NULL, KEY(updated)) ENGINE=InnoDB");
    $db->query("CREATE TABLE IF NOT EXISTS addon_contratos_contact_requests (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, document VARCHAR(14) NOT NULL, whatsapp VARCHAR(15) NOT NULL, verified_contact_hash CHAR(64) NOT NULL, created DATETIME NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending', UNIQUE KEY request_contact(document,whatsapp), KEY(status,created)) ENGINE=InnoDB");
}
function contratos_contact_attempt($db,$document,$purpose='contact') {
    // Atomic reservations persist across browser sessions; no raw IP or document is logged.
    foreach(array(array($purpose.':document:'.$document,$purpose==='selfie'?30:5),array($purpose.':ip:'.($_SERVER['REMOTE_ADDR']??'unknown'),$purpose==='selfie'?120:60))as$limit){
        $bucket=hash('sha256',$limit[0]);
        $s=$db->prepare("INSERT INTO addon_contratos_public_limits(bucket,attempts,started,updated) VALUES(?,1,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts=IF(started<UTC_TIMESTAMP()-INTERVAL 15 MINUTE,1,LEAST(attempts+1,100000)), started=IF(started<UTC_TIMESTAMP()-INTERVAL 15 MINUTE,UTC_TIMESTAMP(),started),updated=UTC_TIMESTAMP()");
        $s->bind_param('s',$bucket);if(!$s->execute())throw new RuntimeException('Contact limiter reservation failed');$s->close();
        $s=$db->prepare('SELECT attempts FROM addon_contratos_public_limits WHERE bucket=?');$s->bind_param('s',$bucket);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();
        if(!$row)throw new RuntimeException('Contact limiter unavailable');
        if((int)$row['attempts']>$limit[1])throw new DomainException('Limite de tentativas atingido. Aguarde 15 minutos ou fale com o provedor.',429);
    }
    $db->query('DELETE FROM addon_contratos_public_limits WHERE updated<UTC_TIMESTAMP()-INTERVAL 1 DAY LIMIT 100');
}
function contratos_contact_valid($rows,$db=null) {
    contratos_public_start();$proof=$_SESSION['contratos_contact_proof']??array();
    if(($proof['expires']??0)<time()||!hash_equals((string)($proof['document']??''),(string)($_SESSION['contratos_public_document']??'')))return false;
    if(!empty($proof['exception'])){
        if(!$db||!contratos_contact_exception_valid($db,(int)$proof['exception'],(string)($proof['uuid']??'')))return false;
        foreach($rows as$row)if((string)$row['uuid_cliente']===(string)$proof['uuid']&&($row['cli_ativado']??'')==='s'&&contratos_document_digits($row['cpf_cnpj'])===$proof['document'])return true;
        return false;
    }
    foreach(contratos_contact_numbers($rows)as$number=>$label)if(hash_equals((string)($proof['contact']??''),hash('sha256',(string)$number)))return true;
    return false;
}
function contratos_contact_require($rows,$db=null) {
    if(!contratos_contact_valid($rows,$db))throw new DomainException('Confirme o contato cadastrado antes de acessar os contratos.',403);
}
