<?php
function contratos_contact_exception_schema($db) {
 if(!$db->query("CREATE TABLE IF NOT EXISTS addon_contratos_contact_exceptions (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, uuid VARCHAR(64) NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE, authorized_by VARCHAR(100) NOT NULL, authorized_at DATETIME NOT NULL, expires DATETIME NOT NULL, consumed DATETIME NULL, revoked DATETIME NULL, revoked_by VARCHAR(100) NULL, KEY(uuid,expires)) ENGINE=InnoDB"))throw new RuntimeException('Contact exception schema unavailable');
}
function contratos_contact_exception_valid($db,$id,$uuid) {
 $s=$db->prepare('SELECT id FROM addon_contratos_contact_exceptions WHERE id=? AND uuid=? AND expires>UTC_TIMESTAMP() AND consumed IS NULL AND revoked IS NULL');$s->bind_param('is',$id,$uuid);if(!$s->execute())throw new RuntimeException('Contact exception unavailable');$row=$s->get_result()->fetch_assoc();$s->close();return (bool)$row;
}
function contratos_contact_rows($db,$document) {
 $rows=contratos_installations($db,$document);$proof=$_SESSION['contratos_contact_proof']??array();
 if(!empty($proof['exception']))$rows=array_values(array_filter($rows,function($row)use($proof){return (string)$row['uuid_cliente']===(string)($proof['uuid']??'');}));
 return $rows;
}
