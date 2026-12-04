<?php
// Inspect the installed vendor variable engine; never execute a contract workflow.
if(!function_exists('mka_contract_native_method')){
function mka_contract_engine_capture_tokens($code,&$names,$key){
    $tokens=token_get_all('<?php '.$code);$waiting=false;
    foreach($tokens as$t){
        if(!is_array($t))continue;
        if($t[0]===T_FUNCTION){$waiting=true;continue;}
        if($waiting&&$t[0]===T_STRING){$names[$t[1]]='mka_contract_codec_'.bin2hex(random_bytes(12));$waiting=false;}
    }
    $out='';
    foreach($tokens as$t){
        if(!is_array($t)){$out.=$t;continue;}
        if($t[0]===T_OPEN_TAG)continue;
        // Capture the decrypted class, rather than evaluating/redeclaring it.
        if($t[0]===T_EVAL)$out.='$GLOBALS['.var_export($key,true).']=';
        elseif($t[0]===T_STRING&&isset($names[$t[1]]))$out.=$names[$t[1]];
        else$out.=$t[1];
    }
    return$out;
}
function mka_contract_native_source($path,$captureClass=false){
    $raw=file_get_contents($path);
    if(!is_string($raw)||strlen($raw)>4000000)throw new RuntimeException('Arquivo nativo de variáveis inválido.');
    if(preg_match_all('/\beval\s*\(/',$raw,$hits,PREG_OFFSET_CAPTURE)!==2)throw new RuntimeException('Formato nativo de variáveis não reconhecido.');
    $position=$hits[0][1][1];$tail=substr($raw,$position);$end=strpos($tail,'?>');
    if($end===false||!preg_match('/^eval\s*\(([\s\S]*)\);\s*return\s*;\s*$/',substr($tail,0,$end),$match))throw new RuntimeException('Conteúdo nativo de variáveis não reconhecido.');
    $expression=preg_replace('/\b__cFILE[a-f0-9]+__\b/',var_export($path,true),$match[1],-1,$replaced);
    if(!$replaced)throw new RuntimeException('Referência do arquivo nativo ausente.');
    $prefix=substr($raw,0,$position);$names=array();$key='mka_contract_capture_'.bin2hex(random_bytes(12));
    if($captureClass){
        if(!preg_match("/^<\\?php\\s+eval\\(base64_decode\\('([^']+)'\\)\\);/",$prefix,$init))throw new RuntimeException('Inicializador nativo não reconhecido.');
        $bootstrap=base64_decode($init[1],true);if($bootstrap===false)throw new RuntimeException('Inicializador nativo inválido.');
        $bootstrap=mka_contract_engine_capture_tokens($bootstrap,$names,$key);
        $between=rtrim(substr($prefix,strlen($init[0])),"@ \r\n\t");
        $prefix='<?php eval(base64_decode('.var_export(base64_encode($bootstrap),true).'));'.mka_contract_engine_capture_tokens($between,$names,$key);
    }
    try{
        eval('?>'.$prefix.'$mkaContractDecoded=('.$expression.');');
        if(!isset($mkaContractDecoded)||!is_string($mkaContractDecoded))throw new RuntimeException('Não foi possível ler o gerador nativo.');
        if(!$captureClass)return$mkaContractDecoded;
        if(preg_match('/\bclass\s+MKAC_VARS\b/',$mkaContractDecoded))return$mkaContractDecoded;
        eval(mka_contract_engine_capture_tokens($mkaContractDecoded,$names,$key));
        $body=$GLOBALS[$key]??null;
        if(!is_string($body)||!preg_match('/\bclass\s+MKAC_VARS\b/',$body))throw new RuntimeException('Classe de variáveis nativa não reconhecida.');
        return$body;
    }finally{unset($GLOBALS[$key]);}
}
function mka_contract_method_from_generator($body){
    $pattern='/\$(\w+)\s*=\s*new\s+MKAC_VARS\(\s*[\x27\x22]cliente[\x27\x22]\s*,\s*\$\w+\s*\)\s*;\s*(\$\w+)\s*=\s*\$\1->(\w+)\(\s*\2\s*\)\s*;/';
    if(preg_match_all($pattern,$body,$matches)!==1)return null;
    return$matches[3][0];
}
function mka_contract_method_from_legacy_class($body){
    // Older releases compose provider/client/plan substitutions in this entry.
    // Identify its semantics, not its obfuscated name or reflection order.
    $pattern='/function\s+(\w+)\s*\(\s*(\$\w+)\s*\)\s*\{\s*\$this->texto\s*=\s*\2\s*;\s*switch\s*\(\s*\$this->tipo\s*\)/';
    if(preg_match_all($pattern,$body,$m)!==1||strpos($body,'new MKAC_CLIENTE')===false||strpos($body,'new MKAC_PROVEDOR')===false||strpos($body,'new MKAC_PLANO')===false||!preg_match('/return\s+\$this->texto\s*;/',$body))return null;
    return$m[1][0];
}
function mka_contract_native_method($root='/opt/mk-auth'){
    static$cache=array();if(isset($cache[$root]))return$cache[$root];
    $entry=null;
    foreach(array('/admin/gera_contrato.hhvm','/admin/gera_contrato.php')as$name)if(is_file($root.$name)){$entry=$root.$name;break;}
    if($entry===null){
        // Standalone compatibility fixtures and already verified older engines.
        foreach(array('FAUKHKHMMAMMKMUMMMUMHKTMUKTMTAMMT','FKTMAKTMKKHMKKUATMAMTKMKAKHAKAHAK')as$known)if(method_exists('MKAC_VARS',$known))return$known;
        throw new RuntimeException('Gerador nativo de contratos não encontrado.');
    }
    $raw=file_get_contents($entry);
    if(strpos($raw,'mka-suite-equipment-contract-v1')!==false){
        if(!preg_match('/\$mkaEquipmentOriginal=\x27([^\x27]+)\x27;/',$raw,$saved)||!preg_match('~^/var/lib/mkauth-suite-equipment/gera_contrato-([a-f0-9]{64})[.]hhvm$~',$saved[1],$digest)||is_link($saved[1])||!is_file($saved[1])||hash_file('sha256',$saved[1])!==$digest[1])throw new RuntimeException('Original nativo do contrato não confirmado.');
        $entry=$saved[1];
    }
    $body=mka_contract_native_source($entry);$method=mka_contract_method_from_generator($body);
    if($method===null&&strpos($body,'MKAC_VARS')===false){
        $vars=null;foreach(array('/classes/vars.class','/libs/vars.class')as$name)if(is_file($root.$name)){$vars=$root.$name;break;}
        if($vars!==null)$method=mka_contract_method_from_legacy_class(mka_contract_native_source($vars,true));
    }
    if($method===null||!method_exists('MKAC_VARS',$method))throw new RuntimeException('Não foi possível identificar com segurança o gerador de variáveis nativo.');
    $reflection=new ReflectionMethod('MKAC_VARS',$method);
    if(!$reflection->isPublic()||$reflection->isStatic()||$reflection->getNumberOfParameters()!==1||$reflection->getNumberOfRequiredParameters()>1)throw new RuntimeException('Assinatura do gerador nativo incompatível.');
    return$cache[$root]=$method;
}
}
