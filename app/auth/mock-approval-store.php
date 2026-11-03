<?php
declare(strict_types=1);
/** Shared by the isolated target and operator inbox; never served by the target. */
function mock_approval_update(string $directory,string $id,callable $operation): mixed {
    if(!preg_match('/^[a-f0-9]{32}$/D',$id)) { return null; }
    $path=$directory.'/app-'.$id.'.json';
    if(!is_file($path) || is_link($path)) { return null; }
    $file=fopen($path,'r+');
    if(!$file) { throw new RuntimeException('Approval store unavailable'); }
    try {
        if(!flock($file,LOCK_EX)) { throw new RuntimeException('Approval lock unavailable'); }
        $record=json_decode(stream_get_contents($file),true,32,JSON_THROW_ON_ERROR);
        if(!is_array($record)) { throw new RuntimeException('Invalid approval record'); }
        $before=$record; $result=$operation($record);
        if($before!==$record) {
            $json=json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            rewind($file);
            if(!ftruncate($file,0) || fwrite($file,$json)!==strlen($json) || !fflush($file)) { throw new RuntimeException('Approval write failed'); }
        }
        return $result;
    } finally { flock($file,LOCK_UN); fclose($file); }
}
