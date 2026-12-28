<?php
require_once __DIR__.'/admin_access.php';
require_once __DIR__.'/installation_selection.php';

function contratos_backup_files($rows, $groups, $base) {
    if (!is_dir($base) || !is_readable($base)) throw new RuntimeException('Storage unavailable');
    while ($row = $rows->fetch_assoc()) {
        $uuid = (string)$row['uuid_cliente'];
        if (!contratos_admin_client_allowed($row, $groups) || !contratos_uuid_valid($uuid)) continue;
        foreach (contratos_existing_documents($base, $uuid) as $path) {
            if (!is_readable($path)) throw new RuntimeException('Unreadable document');
            yield array($row, $path);
        }
    }
}

function contratos_backup_zip($files, $path) {
    $archive = new ZipArchive();
    if ($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true)
        throw new RuntimeException('ZIP unavailable');
    $checks = array();
    $bytes = 0;
    try {
        foreach ($files as list($row, $file)) {
            $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $row['nome_cliente'].'_'.($row['nome_contrato'] ?? 'Anexado'));
            $name = $row['uuid_cliente'].'/'.substr($prefix,0,96).'_'.basename($file);
            if (isset($checks[$name])) throw new RuntimeException('Duplicate document');
            $size = filesize($file);
            $hash = hash_file('sha256', $file);
            if (!$hash || !$size || is_link($file)) throw new RuntimeException('Invalid document');
            $checks[$name] = $hash;
            $bytes += $size + 1024;
            if (!$archive->addFile($file, $name)) throw new RuntimeException('ZIP add failed');
        }
        if (!$checks) throw new DomainException('Nenhum documento disponível para exportar.',404);
        if (disk_free_space(dirname($path)) < $bytes * 1.02) throw new RuntimeException('Storage full');
    } catch (Throwable $e) {
        $archive->unchangeAll();
        $archive->close();
        throw $e;
    }
    if (!$archive->close() || $archive->open($path, ZipArchive::CHECKCONS) !== true)
        throw new RuntimeException('ZIP finalization failed');
    try {
        if ($archive->numFiles !== count($checks)) throw new RuntimeException('ZIP incomplete');
        foreach ($checks as $name => $expected) {
            $stream = $archive->getStream($name);
            if (!$stream) throw new RuntimeException('ZIP read failed');
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            fclose($stream);
            if (!hash_equals($expected, hash_final($hash))) throw new RuntimeException('ZIP mismatch');
        }
    } finally {
        $archive->close();
    }
    return count($checks);
}

function contratos_backup_rows($conecta) {
$sql = "SELECT c.nome AS nome_cliente, c.contrato, c.uuid_cliente, c.grupo, sc.nome AS nome_contrato
        FROM sis_cliente c
        LEFT JOIN sis_contrato sc ON c.contrato = sc.codigo
        WHERE c.cli_ativado = 's'
        ORDER BY c.nome ASC";

return $conecta->query($sql);

}
