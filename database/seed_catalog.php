<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/reservation-copy.php';
require_once dirname(__DIR__).'/app/post-specific-copy.php';
$content=json_decode(file_get_contents(__DIR__.'/content.json'),true,512,JSON_THROW_ON_ERROR);
foreach($content['posts'] as $p) {
    $p=post_specific_copy_for_seed($p);
    if(!query('SELECT 1 FROM public_posts WHERE title=?',[$p['title']])->fetchColumn()) {
        query('INSERT INTO public_posts(category,title,body,published_on,closes_on) VALUES(?,?,?,?,?)',[$p['category'],$p['title'],$p['body'],$p['published_on'],$p['closes_on']]);
    }
}
foreach($content['offers'] as $o) {
    $o=reservation_copy_for_seed($o);
    if(!query('SELECT 1 FROM service_offers WHERE title=?',[$o['title']])->fetchColumn()) {
        query('INSERT INTO service_offers(kind,title,location,summary,description,price,capacity) VALUES(?,?,?,?,?,?,?)',[$o['kind'],$o['title'],$o['location'],$o['summary'],$o['description'],$o['price'],$o['capacity']]);
    }
}
echo "Service catalog and editorial posts ready.\n";
foreach($content['datasets']??[] as $d) {
    if(query('SELECT 1 FROM dataset_catalog WHERE slug=?',[$d['slug']])->fetchColumn()) { continue; }
    $pdo=db(); $pdo->beginTransaction();
    try {
        query('INSERT INTO dataset_catalog(slug,title,department,frequency,updated_on,description,fields) VALUES(?,?,?,?,?,?,?)',[$d['slug'],$d['title'],$d['department'],$d['frequency'],$d['updated_on'],$d['description'],json_encode($d['fields'],JSON_UNESCAPED_UNICODE)]);
        $id=(int)$pdo->lastInsertId();
        foreach($d['rows'] as $i=>$row) { query('INSERT INTO dataset_records(dataset_id,position,payload) VALUES(?,?,?)',[$id,$i,json_encode($row,JSON_UNESCAPED_UNICODE)]); }
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
}
echo "Public dataset catalog and records ready.\n";
