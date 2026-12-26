<?php
// Local face-presence detector, adapted from pico.js (MIT, Nenad Markus).
// This does not identify a person, match an ID, or establish liveness.
function contratos_face_model() {
 static $model;if($model!==null)return $model;
 $bytes=file_get_contents(dirname(__DIR__).'/vendor/pico/facefinder');
 if(!is_string($bytes)||strlen($bytes)!==239632||!hash_equals('d8014993e7298c7b1865d1f8b855d6dbf4ec5c808bf879e2091ab6837abf90cd',hash('sha256',$bytes)))throw new RuntimeException('Face model unavailable');
 $header=unpack('Vdepth/Vtrees',substr($bytes,8,8));$depth=$header['depth'];$trees=$header['trees'];
 if($depth!==6||$trees!==468)throw new RuntimeException('Face model format unsupported');
 $p=16;$model=array();
 for($i=0;$i<$trees;$i++){
  $codes=array_values(unpack('c*',"\0\0\0\0".substr($bytes,$p,252)));$p+=252;
  $predictions=array_values(unpack('g*',substr($bytes,$p,256)));$p+=256;
  $threshold=unpack('gvalue',substr($bytes,$p,4))['value'];$p+=4;
  $model[]=array($codes,$predictions,$threshold);
 }
 return $model;
}
function contratos_face_score($r,$c,$size,$pixels,$width,$model) {
 $r*=256;$c*=256;$score=0;
 foreach($model as$tree){
  $idx=1;$code=$tree[0];
  for($depth=0;$depth<6;$depth++){
   $offset=4*$idx;
   $one=(((int)($r+$code[$offset]*$size))>>8)*$width+(((int)($c+$code[$offset+1]*$size))>>8);
   $two=(((int)($r+$code[$offset+2]*$size))>>8)*$width+(((int)($c+$code[$offset+3]*$size))>>8);
   $idx=2*$idx+(ord($pixels[$one])<=ord($pixels[$two])?1:0);
  }
  $score+=$tree[1][$idx-64];if($score<=$tree[2])return -1;
 }
 return $score-$tree[2];
}
function contratos_selfie_has_face($bytes) {
 if(!is_string($bytes)||strlen($bytes)>2*1024*1024)throw new DomainException('Envie uma foto de até 2 MB.',422);
 $info=@getimagesizefromstring($bytes);
 if(!$info||!in_array($info[2],array(IMAGETYPE_JPEG,IMAGETYPE_PNG),true)||$info[0]<80||$info[1]<80||$info[0]*$info[1]>12000000)throw new DomainException('Foto inválida. Tire uma nova foto com o rosto visível.',422);
 $source=@imagecreatefromstring($bytes);if(!$source)throw new DomainException('Não foi possível abrir a foto.',422);
 $ratio=min(1,320/max($info[0],$info[1]));$width=(int)round($info[0]*$ratio);$height=(int)round($info[1]*$ratio);
 $image=imagecreatetruecolor($width,$height);imagecopyresampled($image,$source,0,0,0,0,$width,$height,$info[0],$info[1]);imagedestroy($source);
 $pixels='';for($r=0;$r<$height;$r++)for($c=0;$c<$width;$c++){$rgb=imagecolorat($image,$c,$r);$pixels.=chr((int)((2*(($rgb>>16)&255)+5*(($rgb>>8)&255)+($rgb&255))/8));}imagedestroy($image);
 $model=contratos_face_model();$deadline=microtime(true)+4;
 for($size=48;$size<=min($width,$height);$size*=1.2){
  $step=max(1,(int)($size*.1));$offset=(int)($size/2+1);
  for($r=$offset;$r<=$height-$offset;$r+=$step){
   if(microtime(true)>$deadline)throw new DomainException('Não foi possível validar a foto. Entre em contato com o provedor.',422);
   for($c=$offset;$c<=$width-$offset;$c+=$step)if(contratos_face_score($r,$c,$size,$pixels,$width,$model)>5)return true;
  }
 }
 return false;
}
