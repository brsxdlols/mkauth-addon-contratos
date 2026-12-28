<?php
require __DIR__.'/../addons/contratos/functions/backup_export.php';
class BackupRows {
    private $rows = array();
    function __construct() {
        foreach (array('a'=>'north','b'=>'south','c'=>'north') as $id=>$group)
            $this->rows[]=array('uuid_cliente'=>$id,'grupo'=>$group,'nome_cliente'=>'Same','nome_contrato'=>'Plan');
    }
    function fetch_assoc(){return array_shift($this->rows);}
}
$base=tempnam(sys_get_temp_dir(),'backup-');
if (!$base || !unlink($base) || !mkdir($base,0700)) throw new RuntimeException('Temporary fixture unavailable');
try {
    foreach (array('a','b','c') as $id) {
        mkdir($base.'/'.$id);
        file_put_contents($base.'/'.$id.'/contrato_x.pdf','pdf-'.$id);
    }
    if (PHP_OS !== 'WINNT') symlink($base.'/b/contrato_x.pdf',$base.'/a/contrato_link.pdf');
    foreach (array(array('north'),array('south'),null) as $i=>$groups) {
        $path=$base.'/'.$i.'.zip';
        $count=contratos_backup_zip(contratos_backup_files(new BackupRows(),$groups,$base),$path);
        $zip=new ZipArchive();
        if ($zip->open($path)!==true || $count!==array(2,1,3)[$i]) throw new RuntimeException('Unexpected count');
        foreach (array(array('a','c'),array('b'),array('a','b','c'))[$i] as $id)
            if ($zip->getFromName($id.'/Same_Plan_contrato_x.pdf')!=='pdf-'.$id) throw new RuntimeException('Wrong group');
        $zip->close();
    }
    file_put_contents($base.'/c/contrato_x.pdf','');
    try {
        contratos_backup_zip(contratos_backup_files(new BackupRows(),null,$base),$base.'/bad.zip');
        throw new LogicException('Incomplete ZIP accepted');
    } catch (RuntimeException $expected) { if ($expected->getMessage()!=='Invalid document') throw $expected; }
    echo "PASS backup scope, custom directory, namesakes, symlinks, bytes and incomplete document rejection\n";
} finally {
    foreach (glob($base.'/*/*') as $file) unlink($file);
    foreach (glob($base.'/*') as $file) is_dir($file)?rmdir($file):unlink($file);
    rmdir($base);
}
