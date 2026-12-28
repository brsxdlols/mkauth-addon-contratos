<?php
function contratos_asset_version() {
    static $version;
    if($version!==null)return $version;
    $manifest=json_decode((string)file_get_contents(dirname(__DIR__).'/manifest.json'),true);
    $value=is_array($manifest)?($manifest['version']??''):'';
    return $version=is_string($value)&&preg_match('/^[A-Za-z0-9._-]{1,32}$/D',$value)?$value:'2.6.6';
}
