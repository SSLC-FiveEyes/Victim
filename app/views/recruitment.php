<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/public-info.php';

/** Search the existing public recruitment posts without changing their data. */
function render_recruitment_notices(): void {
    $qRaw=$_GET['q']??'';
    $q=limited_text(is_string($qRaw)?$qRaw:'',100);
    $rawPage=$_GET['page']??'1';
    $page=1;
    if (is_string($rawPage) && preg_match('/\A[0-9]+\z/D',$rawPage)) {
        $digits=ltrim($rawPage,'0');
        $page=strlen($digits)>8 ? PHP_INT_MAX : (int)$digits;
    }
    $page=max(1,$page);
    $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
    $where="category='채용' AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $args=[$like,$like];
    $total=(int)query('SELECT COUNT(*) FROM public_posts WHERE '.$where,$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10));
    $page=min($page,$pages);
    $offset=($page-1)*10;
    $rows=query('SELECT id,title,published_on,closes_on FROM public_posts WHERE '.$where.' ORDER BY published_on DESC,id DESC LIMIT 10 OFFSET '.$offset,$args)->fetchAll();
    $pageUrl=static function(int $number) use ($q): string {
        return '/service.php?'.http_build_query(['topic'=>'intro-4-5','q'=>$q,'page'=>$number]).'#recruitment-list';
    };
    ?>
<section class="guide-block recruitment-board" id="recruitment-list" aria-labelledby="recruitment-heading">
    <h3 id="recruitment-heading">채용공지 목록</h3>
    <p>공고의 제목과 내용을 검색하고 상세 안내를 확인할 수 있습니다. 이 누리집에서는 실제 지원서를 접수하지 않습니다.</p>
    <div class="recruitment-tools"><p class="recruitment-total">총 <strong><?=$total?></strong>건</p>
        <form class="search-form recruitment-search" method="get" action="/service.php" role="search">
            <input type="hidden" name="topic" value="intro-4-5">
            <label for="recruitment-q" class="sr-only">채용공지 검색</label>
            <input id="recruitment-q" type="search" name="q" maxlength="100" value="<?=e($q)?>" placeholder="제목 또는 내용 검색">
            <button class="button" type="submit">검색</button>
        </form>
    </div>
    <div class="table-wrap guide-table"><table>
        <caption class="sr-only">채용공지 목록: 상태, 제목, 게시일과 마감일</caption>
        <thead><tr><th scope="col">상태</th><th scope="col">제목</th><th scope="col">게시일</th><th scope="col">마감일</th></tr></thead>
        <tbody><?php foreach($rows as $row): ?><tr class="recruitment-row"><td><?=e(public_post_status($row))?></td><td><a class="table-title" href="/information.php?id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td><?=e($row['published_on'])?></td><td><?=e($row['closes_on']??'—')?></td></tr><?php endforeach; ?>
        <?php if(!$rows): ?><tr><td colspan="4" class="empty">검색 결과가 없습니다. 다른 검색어로 확인해 주세요.</td></tr><?php endif; ?></tbody>
    </table></div>
    <?php if($pages>1): ?><nav class="recruitment-pagination" aria-label="채용공지 페이지">
        <?php if($page>1): ?><a href="<?=e($pageUrl($page-1))?>">이전</a><?php endif; ?>
        <span aria-current="page"><?=$page?> / <?=$pages?></span>
        <?php if($page<$pages): ?><a href="<?=e($pageUrl($page+1))?>">다음</a><?php endif; ?>
    </nav><?php endif; ?>
    <a class="button button-outline" href="/information.php?category=<?=rawurlencode('채용')?>">채용 공고 전체 보기</a>
</section>
<?php }
