<?php
function contratos_admin_unsigned($db,$uuid,$base) {
 $client=contratos_admin_assert_client($db,$uuid);
 $s=$db->prepare('SELECT c.*,m.texto AS modelo_texto,m.ativo AS modelo_ativo FROM sis_cliente c LEFT JOIN sis_contrato m ON m.codigo=c.contrato WHERE c.uuid_cliente=?');$s->bind_param('s',$uuid);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();
 require_once __DIR__.'/legacy_suite_documents.php';$legacy=contratos_legacy_documents($db);$row['legacy_document']=isset($legacy[$uuid]);
 if(contratos_installation_reason($row,contratos_existing_documents($base,$uuid))!=='eligible')throw new DomainException('A liberação está disponível somente para contrato ainda não assinado e disponível para assinatura.',409);
 return $client;
}
