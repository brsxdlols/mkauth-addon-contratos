<?php
require_once __DIR__.'/functions/backup_export.php';
contratos_admin_bootstrap();
require __DIR__.'/database/conexao.php';
$groups = contratos_admin_scope($conecta);
$operator = $_SESSION['MKA_Usuario'] ?? $_SESSION['MM_Usuario'];
session_write_close();
$rows = contratos_backup_rows($conecta);
if (!$rows) throw new RuntimeException('Backup query failed');
$path = tempnam(sys_get_temp_dir(), 'contracts-');
if (!$path) throw new RuntimeException('Temporary storage unavailable');
ignore_user_abort(true);
register_shutdown_function(function() use ($path) { if (is_file($path)) @unlink($path); });
try {
    $count = contratos_backup_zip(contratos_backup_files($rows,$groups,CONTRATOS_DIR), $path);
    clearstatcache(true,$path);
    $size = filesize($path);
    if (!$size) throw new RuntimeException('ZIP empty');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="contratos_backup_'.date('Y-m-d_H-i-s').'.zip"');
    header('Content-Length: '.$size);
    header('X-Contract-Count: '.$count);
    $sent = readfile($path);
    error_log('[contratos] '.json_encode(array('backup'=>$operator,'documents'=>$count,'complete'=>$sent===$size && !connection_aborted())));
} finally {
    if (is_file($path)) unlink($path);
}
