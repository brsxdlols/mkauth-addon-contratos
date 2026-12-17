<?php
// Dedicated disposable database only; never query/update a provider's sis_cliente.
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(isset($argv[1])){require $argv[1].'/include/configure.php';require $argv[1].'/include/conexao.php';$db=$LOADMYSQL;}
elseif(getenv('TEST_SQL_PASSWORD')){$db=new mysqli(getenv('TEST_SQL_HOST')?:'127.0.0.1',getenv('TEST_SQL_USER')?:'root',getenv('TEST_SQL_PASSWORD'),null,(int)(getenv('TEST_SQL_PORT')?:3306));}
else{echo "SKIP explicit isolated database connection absent\n";exit;}
require __DIR__.'/../addons/contratos/functions/installation_selection.php';
$original=$db->query('SELECT DATABASE()')->fetch_row()[0];$name='suite_multi_fixture_'.bin2hex(random_bytes(6));
if(!preg_match('/^suite_multi_fixture_[a-f0-9]{12}$/D',$name))throw new RuntimeException('Unsafe fixture');
$db->query('CREATE DATABASE `'.$name.'` CHARACTER SET utf8');$db->select_db($name);
$directory=sys_get_temp_dir().'/'.$name;mkdir($directory,0700);
try{
 $engines=array('InnoDB');$q=$db->query('SHOW ENGINES');while($e=$q->fetch_assoc())if(strtoupper($e['Engine'])==='TOKUDB'&&$e['Support']==='YES')$engines[]=$e['Engine'];
 foreach($engines as$engine){
  $db->query('DROP TABLE IF EXISTS sis_cliente');$db->query('DROP TABLE IF EXISTS sis_contrato');
  $db->query('CREATE TABLE sis_contrato(codigo VARCHAR(40) PRIMARY KEY,nome VARCHAR(100),texto TEXT,ativo VARCHAR(4)) ENGINE='.$engine);
  $db->query('CREATE TABLE sis_cliente(id INT PRIMARY KEY,uuid_cliente VARCHAR(64),nome VARCHAR(100),login VARCHAR(100),cpf_cnpj VARCHAR(40),contrato VARCHAR(40),cli_ativado VARCHAR(1),bloqueado VARCHAR(4)) ENGINE='.$engine);
  $db->query("INSERT INTO sis_contrato VALUES('22','Fixture model','<p>Complete model</p>','sim')");
  $insert=$db->prepare('INSERT INTO sis_cliente VALUES(?,?,?,?,?,?,?,?)');
  for($i=1;$i<=7;$i++){$uuid='installation-'.$i;$label='Fixture '.$i;$login='fixture-'.$i;$cpf=$i%2?'123.456.789-01':'12345678901';$model='22';$active='s';$blocked='nao';$insert->bind_param('isssssss',$i,$uuid,$label,$login,$cpf,$model,$active,$blocked);$insert->execute();}
  $rows=contratos_installations($db,'123.456.789-01');if(count($rows)!==7)throw new RuntimeException('SQL truncated installations');
  $selected=contratos_select_installation($rows,7,'installation-7',$directory);if((int)$selected['id']!==7)throw new RuntimeException('SQL wrong selected installation');
  try{contratos_select_installation($rows,null,null,$directory);throw new RuntimeException('Ambiguous SQL result accepted');}catch(DomainException $error){if($error->getCode()!==409)throw $error;}
  $db->query("UPDATE sis_cliente SET cli_ativado='n' WHERE id=1");$db->query("UPDATE sis_cliente SET login='' WHERE id=2");$db->query("UPDATE sis_cliente SET contrato='missing' WHERE id=3");
  $rows=contratos_installations($db,'12345678901');if(count($rows)!==7)throw new RuntimeException('Inactive/invalid siblings hidden');
  if((int)contratos_select_installation($rows,7,null,$directory)['id']!==7)throw new RuntimeException('Invalid sibling interfered');
  $db->query("UPDATE sis_cliente SET cpf_cnpj='12.345.678/0001-90'");if(count(contratos_installations($db,'12345678000190'))!==7)throw new RuntimeException('CNPJ installations truncated');
  echo 'PASS '.$engine.' prepared CPF/CNPJ normalization, seven installations, exact UUID, ambiguity409, inactive/no-login/missing-model siblings'.PHP_EOL;
 }
}finally{$db->select_db($original?:'mysql');$db->query('DROP DATABASE `'.$name.'`');rmdir($directory);}
