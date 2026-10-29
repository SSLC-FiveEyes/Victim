<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/public-info.php';

/** Read only: both screens show the same public information posts. */
function render_disclosure_board(string $topicKey): void {
    if (!in_array($topicKey,['disclosure-2-1','disclosure-2-2'],true)) {
        throw new InvalidArgumentException('Unsupported public information board');
    }
    $rawQuery=$_GET['q']??'';
    $q=limited_text(is_string($rawQuery)?$rawQuery:'',100);
    $rawPage=$_GET['page']??'1'; $page=1;
    if (is_string($rawPage) && preg_match('/\A[0-9]+\z/D',$rawPage)) {
        $digits=ltrim($rawPage,'0');
        $page=strlen($digits)>8 ? PHP_INT_MAX : (int)$digits;
    }
    $page=max(1,$page);
    $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
    $where="category='정보공개' AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $args=[$like,$like];
    $total=(int)query('SELECT COUNT(*) FROM public_posts WHERE '.$where,$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10)); $page=min($page,$pages); $offset=($page-1)*10;
    $rows=query('SELECT id,title,published_on FROM public_posts WHERE '.$where.' ORDER BY published_on DESC,id DESC LIMIT 10 OFFSET '.$offset,$args)->fetchAll();
    $pageUrl=static function(int $number) use ($q,$topicKey): string {
        return '/service.php?'.http_build_query(['topic'=>$topicKey,'q'=>$q,'page'=>$number]).'#disclosure-list';
    };
    ?>
<section class="guide-block disclosure-board" id="disclosure-list" aria-labelledby="disclosure-heading">
    <h3 id="disclosure-heading"><?=$topicKey==='disclosure-2-1'?'공개자료 목록':'행정정보 목록'?></h3>
    <p>사전정보공표와 행정정보목록은 이 누리집에 게시된 동일한 정보공개 자료를 보여 줍니다. 자료의 제목 또는 내용으로 검색하고 상세 본문을 확인하세요.</p>
    <div class="recruitment-tools"><p class="disclosure-total">총 <strong><?=$total?></strong>건</p>
        <form class="search-form recruitment-search" method="get" action="/service.php" role="search">
            <input type="hidden" name="topic" value="<?=e($topicKey)?>">
            <label for="disclosure-q" class="sr-only">공개자료 검색</label>
            <input id="disclosure-q" type="search" name="q" maxlength="100" value="<?=e($q)?>" placeholder="제목 또는 내용 검색">
            <button class="button" type="submit">검색</button>
        </form>
    </div>
    <div class="table-wrap guide-table"><table>
        <caption class="sr-only">정보공개 게시물의 번호, 제목과 게시일</caption>
        <thead><tr><th scope="col">번호</th><th scope="col">제목</th><th scope="col">게시일</th></tr></thead>
        <tbody><?php foreach($rows as $index=>$row): ?><tr class="disclosure-row"><td><?=$total-$offset-$index?></td><td><a class="table-title" href="/information.php?id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td><?=e($row['published_on'])?></td></tr><?php endforeach; ?>
        <?php if(!$rows): ?><tr><td colspan="3" class="empty">검색 결과가 없습니다. 다른 검색어로 확인해 주세요.</td></tr><?php endif; ?></tbody>
    </table></div>
    <?php if($pages>1): ?><nav class="recruitment-pagination" aria-label="공개자료 페이지">
        <?php if($page>1): ?><a href="<?=e($pageUrl($page-1))?>">이전</a><?php endif; ?>
        <span aria-current="page"><?=$page?> / <?=$pages?></span>
        <?php if($page<$pages): ?><a href="<?=e($pageUrl($page+1))?>">다음</a><?php endif; ?>
    </nav><?php endif; ?>
    <a class="button button-outline" href="/information.php?category=<?=rawurlencode('정보공개')?>">공개자료 전체 보기</a>
</section>
<?php }
