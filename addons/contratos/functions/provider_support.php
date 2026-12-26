<?php
function contratos_provider_support($db) {
 $s=$db->prepare('SELECT fone,celular,email,site FROM sis_provedor LIMIT 1');
 if(!$s||!$s->execute())throw new RuntimeException('Provider support unavailable');
 $row=$s->get_result()->fetch_assoc()?:array();$s->close();$links=array();
 foreach(array('celular'=>'WhatsApp','fone'=>'Telefone')as$field=>$label){
  foreach(preg_split('/[,;|\/\r\n]+/',(string)($row[$field]??''))as$raw){
   $digits=preg_replace('/[^0-9]/','',$raw);$local=$digits;
   if(in_array(strlen($digits),array(12,13),true)&&substr($digits,0,2)==='55')$local=substr($digits,2);
   if(!in_array(strlen($local),array(10,11),true))continue;
   $international='55'.$local;
   $href=$field==='celular'?'https://wa.me/'.$international:'tel:+'.$international;
   $links[$href]=array('label'=>$label.': '.trim($raw),'href'=>$href);
  }
 }
 $email=trim((string)($row['email']??''));if(filter_var($email,FILTER_VALIDATE_EMAIL))$links['email']=array('label'=>$email,'href'=>'mailto:'.$email);
 $site=trim((string)($row['site']??''));if($site!==''&&!preg_match('~^[a-z][a-z0-9+.-]*:~i',$site))$site='https://'.$site;
 if(filter_var($site,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($site,PHP_URL_SCHEME)),array('http','https'),true))$links['site']=array('label'=>'Site do provedor','href'=>$site);
 return array_values($links);
}
