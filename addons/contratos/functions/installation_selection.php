<?php
// BF-CONTRATO-SELECTION-FIX-v1 / public selection V2.9, consolidated.
function contratos_document_digits($value) {
    if(!is_scalar($value)&&$value!==null)return '';
    $digits = preg_replace('/[^0-9]/', '', (string) $value);
    return in_array(strlen($digits), array(11,14), true) ? $digits : '';
}
function contratos_uuid_valid($uuid) {
    return is_string($uuid) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $uuid);
}
function contratos_model_has_text($text) {
    $plain=html_entity_decode(strip_tags((string)$text),ENT_QUOTES,'UTF-8');
    return trim(str_replace(array("\xc2\xa0","\xe2\x80\x8b"),' ',$plain))!=='';
}
function contratos_existing_documents($base, $uuid) {
    if (!contratos_uuid_valid($uuid)) return array();
    $root = realpath($base); $directory = rtrim($base, '/\\').'/'.$uuid;
    if (!$root || is_link($directory) || !is_dir($directory)) return array();
    $resolved = realpath($directory);
    if (!$resolved || dirname($resolved) !== $root) throw new RuntimeException('Invalid storage boundary');
    $files = array();
    foreach (new DirectoryIterator($resolved) as $entry) {
        if ($entry->isLink()) continue;
        if ($entry->isFile() && preg_match('/^contrato_[A-Za-z0-9_-]+\.(?:pdf|jpe?g|png)$/iD', $entry->getFilename())) $files[] = $entry->getPathname();
    }
    return $files;
}
function contratos_installation_reason($row, $documents) {
    if (($row['cli_ativado'] ?? '') !== 's') return 'inactive';
    if (trim((string) ($row['login'] ?? '')) === '' || !contratos_uuid_valid((string) ($row['uuid_cliente'] ?? ''))) return 'invalid_registration';
    if ($documents || !empty($row['legacy_document'])) return 'existing_document';
    if (in_array(strtolower(trim((string) ($row['contrato'] ?? ''))), array('','0','nenhum'), true) || ($row['modelo_ativo'] ?? '') !== 'sim' || !contratos_model_has_text($row['modelo_texto'] ?? '')) return 'invalid_model';
    return 'eligible';
}
function contratos_installations($db, $document) {
    $digits = contratos_document_digits($document);
    if ($digits === '') throw new InvalidArgumentException('Documento inválido.');
    // No LIMIT and no grouping: each native installation retains its own UUID.
    $stmt = $db->prepare("SELECT c.*, m.texto AS modelo_texto, m.nome AS modelo_nome, m.ativo AS modelo_ativo FROM sis_cliente c LEFT JOIN sis_contrato m ON m.codigo=c.contrato WHERE REPLACE(REPLACE(REPLACE(REPLACE(c.cpf_cnpj,'.',''),'-',''),'/',''),' ','')=? ORDER BY c.id");
    if (!$stmt) throw new RuntimeException('Selection query unavailable');
    $stmt->bind_param('s', $digits);
    if (!$stmt->execute()) throw new RuntimeException('Selection query failed');
    $result = $stmt->get_result(); $rows = array();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $stmt->close();
    require_once __DIR__.'/legacy_suite_documents.php';$legacy=contratos_legacy_documents($db);
    foreach($rows as &$row)$row['legacy_document']=isset($legacy[$row['uuid_cliente']]);unset($row);
    return $rows;
}
function contratos_select_installation($rows, $id, $uuid, $base) {
    $pendentesValidos = array();
    foreach ($rows as $row) {
        if ($id !== null && (int) $row['id'] !== (int) $id) continue;
        if ($uuid !== null && (string) $row['uuid_cliente'] !== (string) $uuid) continue;
        $reason=contratos_installation_reason($row,contratos_existing_documents($base,(string)$row['uuid_cliente']));
        if($reason==='eligible')$pendentesValidos[]=$row;
        elseif($id!==null||$uuid!==null){
            $messages=array('inactive'=>'Esta instalação está desativada.','invalid_registration'=>'Cadastro sem identificação válida. Consulte o provedor.','existing_document'=>'Este cadastro já possui contrato. O documento existente foi preservado.','invalid_model'=>'Esta instalação não possui modelo contratual disponível.');
            throw new DomainException($messages[$reason],409);
        }
    }
    if (count($pendentesValidos) !== 1) throw new DomainException('Selecione uma instalação disponível para assinatura.', 409);
    return $pendentesValidos[0];
}
function contratos_grant_matches($grant, $row, $now = null) {
    $now = $now === null ? time() : $now;
    return is_array($grant) && (int) ($grant['expira'] ?? 0) >= $now
        && (int) ($grant['id'] ?? 0) === (int) $row['id']
        && hash_equals((string) ($grant['uuid'] ?? ''), (string) $row['uuid_cliente'])
        && hash_equals((string) ($grant['cpf'] ?? ''), contratos_document_digits($row['cpf_cnpj']))
        && hash_equals((string) ($grant['login'] ?? ''), (string) $row['login'])
        && hash_equals((string) ($grant['modelo'] ?? ''), (string) $row['contrato'])
        && hash_equals((string) ($grant['modelo_hash'] ?? ''), hash('sha256', (string) $row['modelo_texto']));
}
