<?php
header('Content-Type: application/json'); header('Cache-Control: no-store');
function fail($c){http_response_code($c);exit('{}');}
$raw=file_get_contents('php://input'); if(strlen($raw)>100000)fail(413);
$in=json_decode($raw,true); if(!is_array($in)||strlen($in['token']??'')<16)fail(400);
$uid=substr(hash('sha256',$in['token']),0,16);
if($in['op']==='me')exit(json_encode(['id'=>$uid]));
$code=$in['code']??''; if(!preg_match('/^[A-Z0-9]{1,4}$/',$code))fail(400);
$dir=__DIR__.'/data'; if(!is_dir($dir))mkdir($dir,0755);
$file="$dir/$code.php"; $guard="<?php exit;?>";
if($in['op']==='get'&&!is_file($file))exit('{"room":null,"teams":{}}');
if($in['op']==='set'&&!is_file($file))foreach(glob("$dir/*.php") as $old)if(filemtime($old)<time()-172800)unlink($old);
$h=fopen($file,'c+'); if(!$h)fail(500); flock($h,LOCK_EX);
$s=json_decode(substr(stream_get_contents($h),strlen($guard)),true)?:['room'=>null,'teams'=>[]];
if($in['op']!=='get'){
  $f=$in['team']??null; $d=$in['data']??null; $room=$s['room']; $host=$room&&$room['host']===$uid;
  if($f===null){
    if($in['op']!=='set'||!is_array($d)||($room?!$host:($d['host']??'')!==$uid))fail(403);
    $s['room']=$d;
  }else{
    if(!preg_match('/^[0-9]$/',(string)$f)||!$room||(!empty($room['solo'])&&!$host))fail(403);
    $cur=$s['teams'][$f]??null;
    $mine=$cur?($cur['u']===$uid||($host&&$cur['u']==='')):true;
    if(!$mine)fail(403);
    if($in['op']==='del')unset($s['teams'][$f]);
    else{ $u=$d['u']??null; if($u!==$uid&&!($u===''&&$host&&!empty($room['solo'])))fail(403); if($u!=='')foreach($s['teams'] as $k=>$v)if($v['u']===$u&&(string)$k!==(string)$f)unset($s['teams'][$k]);
      $s['teams'][$f]=$d; }
  }
  ftruncate($h,0); rewind($h); fwrite($h,$guard.json_encode($s));
}
fclose($h);
echo json_encode(['room'=>$s['room'],'teams'=>(object)$s['teams']]);
