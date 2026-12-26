<?php
require __DIR__.'/../addons/contratos/functions/selfie_face.php';
$face=file_get_contents($argv[1]);$start=microtime(true);
if(!contratos_selfie_has_face($face))throw new RuntimeException('Known face not detected');
foreach(array(0x000000,0xffffff)as$color){$im=imagecreatetruecolor(360,480);imagefill($im,0,0,$color);ob_start();imagejpeg($im);$bytes=ob_get_clean();imagedestroy($im);if(contratos_selfie_has_face($bytes))throw new RuntimeException('Blank photo accepted');}
mt_srand(1234);$im=imagecreatetruecolor(240,320);for($r=0;$r<320;$r++)for($c=0;$c<240;$c++){ $v=mt_rand(0,255);imagesetpixel($im,$c,$r,($v<<16)|($v<<8)|$v); }ob_start();imagejpeg($im);$bytes=ob_get_clean();imagedestroy($im);if(contratos_selfie_has_face($bytes))throw new RuntimeException('Random noise accepted');
$im=imagecreatetruecolor(240,320);imagefill($im,0,0,0xdddddd);for($r=30;$r<290;$r+=20)for($c=20;$c<220;$c+=20)imagefilledrectangle($im,$c,$r,$c+12,$r+12,0x444444);ob_start();imagejpeg($im);$bytes=ob_get_clean();imagedestroy($im);if(contratos_selfie_has_face($bytes))throw new RuntimeException('Geometric objects accepted');
try{contratos_selfie_has_face('not an image');throw new RuntimeException('Malformed image accepted');}catch(DomainException$e){if($e->getCode()!==422)throw $e;}
echo 'PASS local server-side face detector: positive photo, black/white rejection, invalid image rejection; total '.round(microtime(true)-$start,2)."s\n";
