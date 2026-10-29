<?php
declare(strict_types=1);
/** Link each guide only to its published public resources and attachments. */
function render_usage_library(string $topic): void {
    $resources = [
        'guide-1-1' => ['usage-privacy-guide'],
        'guide-2-1' => ['usage-video-policy-guide'],
        'guide-3-1' => ['usage-email-policy-guide'],
        'guide-4-1' => ['usage-service-charter-guide', 'usage-service-question-form'],
    ];
    $keys = $resources[$topic] ?? [];
    if (!$keys) return;
    $marks = implode(',', array_fill(0, count($keys), '?'));
    $rows = query("SELECT p.id, p.title, p.published_on, f.id AS file_id, f.original_filename, f.mime_type
        FROM public_content p LEFT JOIN public_content_files f ON f.content_id=p.id AND f.purpose='attachment'
        WHERE p.kind='form' AND p.is_published=1 AND p.seed_key IN ($marks)
        ORDER BY p.published_on DESC, p.id DESC, f.id ASC", $keys)->fetchAll();
    ?>
<section class="guide-block usage-documents" aria-labelledby="usage-documents-heading">
<h3 id="usage-documents-heading">관련 자료와 서식</h3>
<p>안내 내용을 자세히 살펴보고 필요한 자료를 내려받을 수 있습니다.</p>
<?php if ($rows): ?>
<div class="table-wrap guide-table"><table><caption class="sr-only">이용안내 관련 자료와 서식</caption><thead><tr><th scope="col">자료명</th><th scope="col">등록일</th><th scope="col">첨부파일</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td><a class="table-title" href="/content.php?kind=form&amp;id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td><?=e($row['published_on'])?></td><td><?php if ($row['file_id']): ?><a href="/content-file.php?id=<?=(int)$row['file_id']?>" download="<?=e($row['original_filename'])?>" aria-label="<?=e($row['title'])?> 다운로드"><?=e($row['mime_type']==='application/pdf'?'PDF':'DOCX')?> 다운로드</a><?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>등록된 관련 자료가 없습니다.</p><?php endif; ?>
<a class="button button-outline" href="/content.php?kind=form">서식자료실 전체 보기 →</a>
</section>
<?php }
