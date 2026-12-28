<?php
// Only a randomly named disposable database is changed by this test.
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(isset($argv[1])){require $argv[1].'/include/configure.php';require $argv[1].'/include/conexao.php';$db=$LOADMYSQL;}
elseif(getenv('TEST_SQL_PASSWORD')){$db=new mysqli(getenv('TEST_SQL_HOST')?:'127.0.0.1',getenv('TEST_SQL_USER')?:'root',getenv('TEST_SQL_PASSWORD'),null,(int)(getenv('TEST_SQL_PORT')?:3306));}
else{echo "SKIP explicit isolated database connection absent\n";exit;}
require __DIR__.'/../addons/contratos/functions/contact_verification.php';
require __DIR__.'/../addons/contratos/functions/selfie_policy.php';
require __DIR__.'/../addons/contratos/functions/contact_exception.php';
$original=$db->query('SELECT DATABASE()')->fetch_row()[0];$name='suite_contact_fixture_'.bin2hex(random_bytes(6));
if(!preg_match('/^suite_contact_fixture_[a-f0-9]{12}$/D',$name))throw new RuntimeException('Unsafe fixture');
$db->query('CREATE DATABASE `'.$name.'`');$db->select_db($name);
function checkContact($condition){if(!$condition)throw new RuntimeException('Contact regression');}
try{
 contratos_contact_schema($db);contratos_contact_schema($db);
 contratos_selfie_schema($db);contratos_selfie_schema($db);
 contratos_contact_exception_schema($db);contratos_contact_exception_schema($db);
 $tokenHash=hash('sha256','synthetic-link-token');$s=$db->prepare("INSERT INTO addon_contratos_contact_exceptions(uuid,token_hash,authorized_by,authorized_at,expires) VALUES('fixture-contract',?,'fixture-admin',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 24 HOUR)");$s->bind_param('s',$tokenHash);$s->execute();$id=$db->insert_id;$s->close();
 if(!contratos_contact_exception_valid($db,$id,'fixture-contract')||contratos_contact_exception_valid($db,$id,'other-contract'))throw new RuntimeException('Contact exception scope regression');
 $db->query('UPDATE addon_contratos_contact_exceptions SET revoked=UTC_TIMESTAMP() WHERE id='.(int)$id);if(contratos_contact_exception_valid($db,$id,'fixture-contract'))throw new RuntimeException('Revoked contact exception accepted');
 $db->query('UPDATE addon_contratos_contact_exceptions SET revoked=NULL,expires=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE id='.(int)$id);if(contratos_contact_exception_valid($db,$id,'fixture-contract'))throw new RuntimeException('Expired contact exception accepted');
 if(contratos_selfie_exception($db,'fixture-contract'))throw new RuntimeException('Unexpected selfie exception');
 $db->query("INSERT INTO addon_contratos_selfie_exceptions(uuid,authorized_by,authorized_at,expires) VALUES('fixture-contract','fixture-operator',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 24 HOUR)");
 if(!contratos_selfie_exception($db,'fixture-contract'))throw new RuntimeException('Authorized exception missing');
 $db->query("UPDATE addon_contratos_selfie_exceptions SET consumed=UTC_TIMESTAMP() WHERE uuid='fixture-contract'");
 if(contratos_selfie_exception($db,'fixture-contract'))throw new RuntimeException('Consumed exception reused');
 $rows=array(array('cli_ativado'=>'s','celular'=>'(11) 99999-4321','fone'=>'1133335678'),array('cli_ativado'=>'s','celular'=>'(21) 98888-1234'));
 checkContact(count(contratos_contact_numbers($rows))===2);
 checkContact(strpos(contratos_contact_mask('11999994321'),'4321')===false);
 checkContact(contratos_contact_numbers(array(array('cli_ativado'=>'s','celular'=>'','fone'=>'(11) 3333-5678')))===array('1133335678'=>'Telefone'));
 checkContact(!contratos_contact_numbers(array(array('cli_ativado'=>'n','celular'=>'11999994321'))));
 $_SERVER['REMOTE_ADDR']='192.0.2.1';
 for($i=0;$i<5;$i++)contratos_contact_attempt($db,'12345678901');
 try{contratos_contact_attempt($db,'12345678901');throw new RuntimeException('Sixth attempt allowed');}catch(DomainException $e){checkContact($e->getCode()===429);}
 $db->query('UPDATE addon_contratos_public_limits SET started=UTC_TIMESTAMP()-INTERVAL 16 MINUTE');contratos_contact_attempt($db,'12345678901');
 $hash=hash('sha256','11999994321');$document='12345678901';$whatsapp='21988881234';
 $s=$db->prepare('INSERT IGNORE INTO addon_contratos_contact_requests(document,whatsapp,verified_contact_hash,created) VALUES(?,?,?,UTC_TIMESTAMP())');$s->bind_param('sss',$document,$whatsapp,$hash);$s->execute();$s->execute();$s->close();
 checkContact((int)$db->query('SELECT COUNT(*) FROM addon_contratos_contact_requests')->fetch_row()[0]===1);
 require_once __DIR__.'/../addons/contratos/functions/signature_completion.php';
 foreach (array(
     array('2028-01-31',1,'2028-02-29'),
     array('2027-01-29',1,'2027-02-28'),
     array('2028-02-29',12,'2029-02-28'),
     array('2027-08-30',6,'2028-02-29'),
     array('2027-12-31',1,'2028-01-31')
 ) as list($start,$term,$end)) {
     checkContact(contratos_save_history($db,'sample','test',$term,'tester',$start));
     checkContact(contratos_get_latest_history($db,'sample')['end_date']===$end);
 }
 checkContact(!contratos_save_history($db,'sample','test',7,'tester','2027-01-01'));
 $db->query("UPDATE addon_contratos_contact_exceptions SET expires=UTC_TIMESTAMP()+INTERVAL 1 DAY, consumed=NULL, revoked=NULL WHERE id=".(int)$id);
 $db->query("INSERT INTO addon_contratos_selfie_exceptions(uuid,authorized_by,authorized_at,expires) VALUES('fixture-contract','test',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 1 DAY)");
 $photo=$db->insert_id;
 try {
     contratos_finish_signature($db,'fixture-contract','login',$id,$photo+1,'2027-01-01');
     throw new LogicException('Invalid selfie accepted');
 } catch(RuntimeException $e) {checkContact($e->getMessage()==='Exception no longer available');}
 checkContact(contratos_contact_exception_valid($db,$id,'fixture-contract'));
 checkContact(!contratos_get_latest_history($db,'fixture-contract'));
 checkContact(contratos_finish_signature($db,'fixture-contract','login',$id,$photo,'2027-01-01'));
 checkContact(!contratos_contact_exception_valid($db,$id,'fixture-contract') && !contratos_selfie_exception($db,'fixture-contract'));
 checkContact(contratos_get_latest_history($db,'fixture-contract')['end_date']==='2028-01-01');
 echo "PASS transaction rollback, exact grants, history, shortened terms, month ends and leap years\n";
 echo "PASS real SQL: idempotent schema, mobile choices, fixed fallback, inactive exclusion, masking, persistent five-attempt limit, window reset, duplicate request prevention\n";
}finally{if($original)$db->select_db($original);$db->query('DROP DATABASE `'.$name.'`');}
