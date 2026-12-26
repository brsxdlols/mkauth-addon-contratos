<?php
require __DIR__.'/../addons/contratos/functions/provider_support.php';
class SupportResult {private $row;function __construct($row){$this->row=$row;}function fetch_assoc(){return $this->row;}}
class SupportStatement {private $row;function __construct($row){$this->row=$row;}function execute(){return true;}function get_result(){return new SupportResult($this->row);}function close(){}}
class SupportDb {public $row;function prepare($sql){return new SupportStatement($this->row);}}
$db=new SupportDb();$db->row=array('celular'=>'(11) 99999-1234','fone'=>'11 3333-5678','email'=>'support@example.invalid','site'=>'example.invalid');
$links=contratos_provider_support($db);if(count($links)!==4||$links[0]['href']!=='https://wa.me/5511999991234'||$links[1]['href']!=='tel:+551133335678')throw new RuntimeException('Provider channels unavailable');
$db->row=array('celular'=>'','fone'=>'','email'=>"bad\r\n@example.invalid",'site'=>'javascript:alert(1)');if(contratos_provider_support($db))throw new RuntimeException('Unsafe support destination accepted');
echo "PASS provider support: native channels, country prefix, missing contacts and unsafe destinations\n";
