<?php
require_once dirname(__DIR__).'/app/views/layout.php';
$q=limited_text($_GET['q']??'',80); $results=[];
$snippet=static function(string $text) use ($q): string {
    $text=trim(preg_replace('/\s+/u',' ',strip_tags($text))??'');
    $position=mb_stripos($text,$q); $start=$position===false?0:max(0,$position-28);
    return ($start>0?'…':'').mb_substr($text,$start,140).(mb_strlen($text)>$start+140?'…':'');
};
if($q!=='') {
    foreach(site_content()['topics'] as $key=>$topic) {
        $pieces=[];
        array_walk_recursive($topic,static function($value) use (&$pieces): void { if(is_string($value)) { $pieces[]=$value; } });
        $enrichedText=site_enrichments()[$key]??[];
        array_walk_recursive($enrichedText,static function($value) use (&$pieces): void { if(is_string($value)) { $pieces[]=$value; } });
        $text=implode(' ',$pieces);
        if(mb_stripos($text,$q)!==false) { $results[]=['안내',$topic['title'],'/service.php?topic='.$key,$snippet($text)]; }
    }
    foreach(site_content()['features']??[] as $key=>$feature) {
        $pieces=[];
        $publicText=[$feature['title'],$feature['intro'],$feature['department']??'',$feature['facts']??[],$feature['sections']??[]];
        array_walk_recursive($publicText,static function($value) use (&$pieces): void { if(is_string($value)) { $pieces[]=$value; } });
        $text=implode(' ',$pieces);
        if(mb_stripos($text,$q)===false) { continue; }
        $url=match($feature['type']??'') {
            'facility'=>'/facilities.php#'.rawurlencode($key),
            'procurement'=>'/information.php?key='.rawurlencode($key),
            default=>'/service.php?topic='.rawurlencode($key),
        };
        $results[]=['대표 서비스',$feature['title'],$url,$snippet($text)];
    }
    // Literal search characters must not become SQL LIKE wildcards.
    $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
    foreach(query("SELECT id,kind,title,body FROM public_content WHERE is_published=1 AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!') ORDER BY published_on DESC,id DESC LIMIT 30",[$like,$like])->fetchAll() as $p) { $labels=['publication'=>'간행물','photo'=>'사진','notice'=>'공지사항','press'=>'보도자료','form'=>'서식']; $results[]=[$labels[$p['kind']]??'공개자료',$p['title'],'/content.php?kind='.rawurlencode($p['kind']).'&id='.$p['id'],$snippet($p['body'])]; }
    foreach(query("SELECT id,title,body FROM news_videos WHERE is_published=1 AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!') ORDER BY published_on DESC,id DESC LIMIT 30",[$like,$like])->fetchAll() as $p) { $results[]=['동영상',$p['title'],'/service.php?topic=news-3-1&id='.$p['id'],$snippet($p['body'])]; }
    foreach(query("SELECT id,title,category,body FROM public_posts WHERE title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!' ORDER BY published_on DESC,id DESC LIMIT 30",[$like,$like])->fetchAll() as $p) { $results[]=[$p['category'],$p['title'],'/information.php?id='.$p['id'],$snippet($p['body'])]; }
    foreach(query("SELECT id,title,body FROM notices WHERE title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!' ORDER BY published_at DESC,id DESC LIMIT 20",[$like,$like])->fetchAll() as $p) { $results[]=['공지',$p['title'],'/notices.php?id='.$p['id'],$snippet($p['body'])]; }
    foreach(query("SELECT id,title,kind,summary,description,location FROM service_offers WHERE title LIKE ? ESCAPE '!' OR kind LIKE ? ESCAPE '!' OR summary LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!' OR location LIKE ? ESCAPE '!' ORDER BY id LIMIT 20",array_fill(0,5,$like))->fetchAll() as $p) { $results[]=['통합예약',$p['title'],'/reservations/?id='.$p['id'],$snippet($p['summary'].' '.$p['description'].' '.$p['location'])]; }
    // The public facilities dataset is separate from internal facility and work records.
    foreach(query("SELECT r.payload FROM dataset_records r JOIN dataset_catalog d ON d.id=r.dataset_id WHERE d.slug=? ORDER BY r.position",['facilities'])->fetchAll() as $record) {
        $facility=json_decode($record['payload'],true);
        if(!is_array($facility) || !is_string($facility['facility_id']??null) || $facility['facility_id']==='' || !is_string($facility['name']??null) || $facility['name']==='') { continue; }
        $fields=[];
        foreach(['name','airport','terminal','floor','category','hours'] as $field) { if(is_string($facility[$field]??null)) { $fields[]=$facility[$field]; } }
        $text=implode(' · ',$fields);
        if(mb_stripos($text,$q)!==false || mb_stripos($facility['facility_id'],$q)!==false) { $results[]=['편의시설',$facility['name'],'/facilities.php?facility='.rawurlencode($facility['facility_id']),$snippet($text)]; }
    }
    foreach(site_content()['datasets'] as $dataset) {
        $text=$dataset['title'].' '.$dataset['description'].' '.implode(' ',array_keys($dataset['fields']));
        if(mb_stripos($text,$q)!==false) { $results[]=['공공데이터',$dataset['title'],'/data.php?dataset='.rawurlencode($dataset['slug']),$snippet($dataset['description'])]; }
    }
}
page_header('통합검색'); sub_hero('통합검색','공개 안내·소식·상품과 공공데이터를 한 곳에서 찾아보세요.','이용안내');
?>
<main id="main" class="container content-section"><form class="search-form" role="search"><label class="sr-only" for="q">통합검색</label><input id="q" name="q" value="<?=e($q)?>" placeholder="무엇을 찾으시나요?" maxlength="80" type="search"><button class="button">검색</button></form><p class="search-summary" role="status"><?=$q!==''?'<strong>'.e($q).'</strong> 표시 결과 '.count($results).'건':'공항 이용, 입찰, 주차 등 필요한 검색어를 입력해 주세요.'?></p><p class="muted">공개 안내와 본문을 검색합니다. 개인 문의·신청 내역과 업체 업무자료는 포함하지 않습니다. 게시물·공지·상품은 분류별 최대 20~30건을 표시하므로 전체 검색 건수와 다를 수 있습니다.</p><div class="search-results"><h2 class="sr-only">공개 검색 결과</h2><?php foreach($results as [$category,$title,$url,$description]):?><a href="<?=e($url)?>"><span class="category"><?=e($category)?></span><h3><?=e($title)?></h3><p><?=e($description)?></p></a><?php endforeach;?><?php if($q!==''&&!$results):?><p class="empty">검색 결과가 없습니다. 다른 검색어나 짧은 단어로 다시 검색해 주세요.</p><?php endif;?></div></main><?php page_footer(); ?>
