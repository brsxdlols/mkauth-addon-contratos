<?php
function contratos_selfie_schema($db) {
 if(!$db->query("CREATE TABLE IF NOT EXISTS addon_contratos_selfie_exceptions (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, uuid VARCHAR(64) NOT NULL, authorized_by VARCHAR(100) NOT NULL, authorized_at DATETIME NOT NULL, expires DATETIME NOT NULL, consumed DATETIME NULL, KEY(uuid,expires)) ENGINE=InnoDB"))throw new RuntimeException('Selfie policy schema unavailable');
}
function contratos_selfie_exception($db,$uuid) {
 $s=$db->prepare('SELECT id FROM addon_contratos_selfie_exceptions WHERE uuid=? AND expires>UTC_TIMESTAMP() AND consumed IS NULL ORDER BY id DESC LIMIT 1');$s->bind_param('s',$uuid);if(!$s->execute())throw new RuntimeException('Selfie policy unavailable');$row=$s->get_result()->fetch_assoc();$s->close();return $row?(int)$row['id']:0;
}
function contratos_selfie_proof($token,$proofToken) {
 contratos_public_start();$proof=$_SESSION['contratos_selfie_proofs'][$token]??array();
 if(!is_string($proofToken)||!hash_equals((string)($proof['token']??''),$proofToken)||($proof['expires']??0)<time())throw new DomainException('Valide uma selfie com o rosto visível antes de enviar o contrato. Se não conseguir, fale com o provedor.',422);
 return $proof;
}
