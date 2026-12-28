"""Parallel PHP exports in a disposable addon copy with simulated native sessions."""
from pathlib import Path
import tempfile, subprocess, shutil, zipfile, io, os
from concurrent.futures import ThreadPoolExecutor

with tempfile.TemporaryDirectory() as temp:
    root = Path(temp)
    addon = root/'admin/addons/contratos'
    shutil.copytree(Path(__file__).resolve().parents[1]/'addons/contratos', addon)
    (addon/'addons.class.php').write_text("""<?php
session_start();
$_SESSION=['MKA_Logado'=>true,'MKA_Usuario'=>getenv('TEST_OPERATOR')];
""")
    (addon/'database/conexao.php').write_text("""<?php
define('CONTRATOS_DIR',getenv('TEST_STORAGE'));
class Rows {
    public $rows, $num_rows;
    function __construct($rows){$this->rows=$rows;$this->num_rows=count($rows);}
    function fetch_assoc(){return array_shift($this->rows);}
    function free(){}
}
class Db {
    public $records,$sql,$value;
    function __construct(){
        foreach (['north','south'] as $group) $this->records[$group]=['grupo'=>$group,'uuid_cliente'=>$group,'cli_ativado'=>'s','nome_cliente'=>'A','nome_contrato'=>'B'];
    }
    function prepare($sql){$this->sql=$sql;return $this;}
    function bind_param($types,$value){$this->value=$value;}
    function execute(){return true;}
    function get_result(){
        if (strpos($this->sql,'sis_perm')!==false) return new Rows($this->value==='blocked'?[]:[['permissao'=>'sim']]);
        if (strpos($this->sql,'sis_acesso')!==false) return new Rows([['cli_grupos'=>$this->value]]);
        return new Rows([$this->records[$this->value]]);
    }
    function query($sql){return new Rows(array_values($this->records));}
    function close(){}
}
$conecta=new Db();
""")
    for group in ('north','south'):
        (root/group).mkdir()
        (root/group/'contrato_x.pdf').write_bytes(group.encode()*10000)
    (addon/'single.php').write_text("<?php $_GET=['uuid'=>'north','arquivo'=>'contrato_x.pdf'];require 'backup_contratos.php';")
    def request(group, script='baixar_zip_contratos.php'):
        return subprocess.run([os.getenv('PHP_BIN','php'),'-d','session.save_path='+temp,script],
            cwd=addon,env=dict(os.environ,TEST_STORAGE=temp,TEST_OPERATOR=group,TMPDIR=temp),
            stdout=subprocess.PIPE,stderr=subprocess.PIPE,check=True).stdout
    groups=['north','south']*4
    with ThreadPoolExecutor(8) as pool:
        for group,data in zip(groups,pool.map(request,groups)):
            with zipfile.ZipFile(io.BytesIO(data)) as archive:
                assert len(archive.namelist())==1
                assert archive.read(group+'/A_B_contrato_x.pdf')==group.encode()*10000
    assert not request('blocked').startswith(b'PK')
    assert request('north','single.php')==b'north'*10000
    assert b'northnorth' not in request('south','single.php')
    page=request('north','backup_contratos.php')
    assert b'uuid=north' in page and b'uuid=south' not in page
    assert not list(root.glob('contracts-*'))
    print('PASS 8 parallel ZIP exports, denied operator, per-file scope, listing and temporary cleanup')
