<?php
require isset($argv[1])?$argv[1]:__DIR__.'/../addons/contratos/functions/admin_access.php';
class ScopeResult{private $row;function __construct($row){$this->row=$row;}function fetch_assoc(){return $this->row;}}
class ScopeStatement{private $db;private $sql;function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}function bind_param($types,&$operator){}function execute(){return true;}function close(){}function get_result(){if(strpos($this->sql,'sis_perm')!==false){if(strpos($this->sql,"nome='perm_clientes'")===false)throw new RuntimeException('Wrong permission: customer counter is not customer access');return new ScopeResult($this->db->customers?array('permissao'=>'sim'):null);}return new ScopeResult($this->db->exists?array('cli_grupos'=>$this->db->groups):null);}}
class ScopeDb{public $customers=true,$exists=true,$groups='';function prepare($sql){return new ScopeStatement($this,$sql);}}
$_SESSION=array('MKA_Usuario'=>'synthetic-attendant');$db=new ScopeDb();
if(contratos_admin_scope($db)!==null)throw new RuntimeException('Attendant with customer access rejected');
$db->groups='Centro, Zona Rural';$groups=contratos_admin_scope($db);
if($groups!==array('Centro','Zona Rural'))throw new RuntimeException('Groups changed');
if(!contratos_admin_client_allowed(array('grupo'=>'Centro'),$groups)||contratos_admin_client_allowed(array('grupo'=>'Outro'),$groups))throw new RuntimeException('Group restriction bypassed');
$db->customers=false;
try{contratos_admin_scope($db);throw new RuntimeException('Operator without customer access admitted');}catch(DomainException$e){if($e->getCode()!==403)throw $e;}
$db->customers=true;$db->exists=false;
try{contratos_admin_scope($db);throw new RuntimeException('Missing operator admitted');}catch(DomainException$e){if($e->getCode()!==403)throw $e;}
$_SESSION=array();try{contratos_admin_scope($db);throw new RuntimeException('Anonymous admitted');}catch(DomainException$e){if($e->getCode()!==403)throw $e;}
echo "PASS customer permission admits attendants without counter permission; group limits, unauthorized and anonymous denial retained\n";
