<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
$id=(int)($_GET['id']??0);
$row=$id?query('SELECT stored_filename,captions_vtt FROM news_videos WHERE id=? AND is_published=1',[$id])->fetch():false;
if(!$row){http_response_code(404);exit;}
header('X-Content-Type-Options: nosniff');
if(($_GET['kind']??'')==='captions') { header('Content-Type: text/vtt; charset=utf-8');echo $row['captions_vtt'];exit; }
if(!preg_match('/\Aseed-news-[a-z0-9-]+\.mp4\z/D',$row['stored_filename'])) {http_response_code(404);exit;}
$dir=realpath(APP_ROOT.'/storage/public-videos');$path=$dir?realpath($dir.'/'.$row['stored_filename']):false;
if(!$path || dirname($path)!==$dir || !is_file($path) || is_link($dir.'/'.$row['stored_filename'])) {http_response_code(404);exit;}
$size=filesize($path);$start=0;$end=$size-1;
header('Content-Type: video/mp4');header('Accept-Ranges: bytes');
header('Content-Disposition: '.(isset($_GET['download'])?'attachment':'inline').'; filename="airport-story.mp4"');
if(isset($_SERVER['HTTP_RANGE'])) {
 $range=$_SERVER['HTTP_RANGE'];
 if(!preg_match('/\Abytes=(\d*)-(\d*)\z/D',$range,$matches) || ($matches[1]==='' && $matches[2]==='')) {header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
 if($matches[1]==='') { $length=(int)$matches[2];if($length<1){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}$start=max(0,$size-$length); }
 else {$start=(int)$matches[1];if($matches[2]!=='')$end=min($end,(int)$matches[2]);}
 if($start >= $size || $end < $start) {header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
 http_response_code(206);header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: '.($end-$start+1));
if(($_SERVER['REQUEST_METHOD']??'GET')==='HEAD')exit;
$file=fopen($path,'rb');if(!$file){http_response_code(404);exit;}fseek($file,$start);$left=$end-$start+1;
while($left>0 && !feof($file)) { $data=fread($file,min(65536,$left));if($data===false || $data==='')break;echo $data;$left-=strlen($data); }
fclose($file);
