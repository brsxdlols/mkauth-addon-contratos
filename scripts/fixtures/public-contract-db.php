<?php
// Disposable HTTP fixture only. Never deploy this file as a database connection.
class PublicFixtureResult {
    public $num_rows;private $rows;
    function __construct($rows){$this->rows=array_values($rows);$this->num_rows=count($rows);}
    function fetch_assoc(){return array_shift($this->rows);}
    function free(){}
}
class PublicFixtureStatement {
    public $affected_rows=1;
    private $sql;private $parameters=array();private $db;
    function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}
    function bind_param($types,&...$parameters){$this->parameters=&$parameters;return true;}
    function execute(){if((strpos($this->sql,"addon_contratos_public_limits")!==false&&strpos($this->sql,"INSERT")!==false)||(strpos($this->sql,'addon_contratos_contact_exceptions')!==false&&preg_match('/^(INSERT|UPDATE)/',$this->sql)))$this->db->result($this->sql,$this->parameters);return true;}
    function get_result(){return $this->db->result($this->sql,$this->parameters);}
    function close(){}
}
class PublicFixtureDb {
    function begin_transaction(){return true;}function commit(){return true;}function rollback(){return true;}
    function prepare($sql){return new PublicFixtureStatement($this,$sql);}
    function query($sql){return $this->result($sql,array());}
    function set_charset($charset){return true;}
    function close(){}
    function result($sql,$parameters){
        if(strpos($sql,'addon_contratos_contact_exceptions')!==false){
            $path=dirname(CONTRACT_FIXTURE_STATE).'/contact-exceptions.json';$rows=is_file($path)?json_decode(file_get_contents($path),true):array();
            if(strpos($sql,'INSERT')===0){$rows[]=array('id'=>count($rows)+1,'uuid'=>$parameters[0],'token_hash'=>$parameters[1],'operator'=>$parameters[2],'expires'=>time()+86400,'revoked'=>false,'consumed'=>false);file_put_contents($path,json_encode($rows));return new PublicFixtureResult(array());}
            if(strpos($sql,'UPDATE')===0){foreach($rows as&$row){if(strpos($sql,'SET revoked')!==false&&$row['uuid']===$parameters[1])$row['revoked']=true;if(strpos($sql,'SET consumed')!==false&&$row['uuid']===$parameters[0]&&$row['id']===$parameters[1])$row['consumed']=true;}unset($row);file_put_contents($path,json_encode($rows));return new PublicFixtureResult(array());}
            $rows=array_values(array_filter($rows,function($row){return !$row['revoked']&&!$row['consumed']&&$row['expires']>time();}));
            if(strpos($sql,'e.token_hash=?')!==false){$rows=array_values(array_filter($rows,function($row)use($parameters){return hash_equals($row['token_hash'],$parameters[0]);}));$clients=json_decode(file_get_contents(CONTRACT_FIXTURE_STATE),true);foreach($rows as&$row){foreach($clients as$c)if($c['uuid_cliente']===$row['uuid'])$row['cpf_cnpj']=$c['cpf_cnpj'];$row['remaining']=$row['expires']-time();}unset($row);}
            else $rows=array_values(array_filter($rows,function($row)use($parameters){return $row['id']===(int)$parameters[0]&&$row['uuid']===$parameters[1];}));
            return new PublicFixtureResult($rows);
        }
        if(strpos($sql,'addon_contratos_selfie_exceptions')!==false)return new PublicFixtureResult(array());
        if(strpos($sql,'addon_contratos_contact_requests')!==false)return new PublicFixtureResult(array(array('total'=>0)));
        if(strpos($sql,'addon_contratos_public_limits')!==false){
            $path=dirname(CONTRACT_FIXTURE_STATE).'/attempts.json';$items=is_file($path)?json_decode(file_get_contents($path),true):array();$key=$parameters[0]??'';
            if(strpos($sql,'INSERT')!==false){$items[$key]=($items[$key]??0)+1;file_put_contents($path,json_encode($items));}
            return new PublicFixtureResult(array(array('attempts'=>$items[$key]??0)));
        }
        $legacyFile=dirname(CONTRACT_FIXTURE_STATE).'/legacy.json';$legacy=is_file($legacyFile)?json_decode(file_get_contents($legacyFile),true):array();
        if(strpos($sql,'SHOW TABLES')!==false)return new PublicFixtureResult($legacy?array(array('table'=>'dashboard_am_contract_attachment'),array('table'=>'dashboard_am_contract_archive')):array());
        if(strpos($sql,'dashboard_am_contract_attachment')!==false){
            if($parameters)$legacy=array_filter($legacy,function($row)use($parameters){return (int)$row['id']===(int)$parameters[0]&&$row['uuid_cliente']===$parameters[1];});
            return new PublicFixtureResult($legacy);
        }
        $clients=json_decode(file_get_contents(CONTRACT_FIXTURE_STATE),true);
        if(strpos($sql,'sis_perm')!==false)return new PublicFixtureResult(array(array('permissao'=>'sim')));
        if(strpos($sql,'sis_acesso')!==false)return new PublicFixtureResult(array(array('cli_grupos'=>'')));
        if(strpos($sql,'sis_contrato_anexo')!==false)return new PublicFixtureResult(array());
        if(strpos($sql,'sis_contrato_historico')!==false){$lines=is_file(CONTRACT_FIXTURE_HISTORY)?file(CONTRACT_FIXTURE_HISTORY):array();$rows=array_map(function($line){return json_decode($line,true);},$lines);if($parameters)$rows=array_values(array_filter($rows,function($row)use($parameters){return $row['uuid_cliente']===$parameters[0];}));return new PublicFixtureResult($rows);}
        if(strpos($sql,'sis_cliente')!==false){
            if(strpos($sql,'c.cpf_cnpj')!==false&&$parameters)$clients=array_filter($clients,function($row)use($parameters){return preg_replace('/[^0-9]/','',$row['cpf_cnpj'])===$parameters[0];});
            if(strpos($sql,'WHERE uuid_cliente=?')!==false&&$parameters)$clients=array_filter($clients,function($row)use($parameters){return $row['uuid_cliente']===$parameters[0];});
            if(strpos($sql,'WHERE c.uuid_cliente=?')!==false&&$parameters)$clients=array_filter($clients,function($row)use($parameters){return $row['uuid_cliente']===$parameters[0];});
            if(strpos($sql,"WHERE c.cli_ativado='s'")!==false)$clients=array_filter($clients,function($row){return $row['cli_ativado']==='s';});
            return new PublicFixtureResult($clients);
        }
        if(strpos($sql,'sis_provedor')!==false)return new PublicFixtureResult(array(array_fill_keys(array('nome','razao','cnpj','endereco','cep','bairro','cidade','estado','fone','celular','email','site'),'Fixture')));
        if(strpos($sql,'sis_plano')!==false)return new PublicFixtureResult(array(array('veldown'=>100000,'valor'=>55)));
        if(strpos($sql,'sis_contrato')!==false)return new PublicFixtureResult(array(array('texto'=>'<h1>Fixture complete model</h1><p>Signature and selfie below</p>','nome'=>'Fixture model')));
        throw new RuntimeException('Unsupported fixture SQL');
    }
}
$conecta=new PublicFixtureDb();
