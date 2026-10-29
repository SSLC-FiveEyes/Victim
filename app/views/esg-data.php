<?php
declare(strict_types=1);

/** Only whole non-negative numeric values are valid activity counts. */
function esg_nonnegative_integer(mixed $value): int|false {
    if (!is_int($value) && !(is_string($value) && preg_match('/\A(?:0|[1-9][0-9]*)\z/D',$value))) { return false; }
    return filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
}

/** Summarize only comparable activity counts; units and quarters remain separate. */
function esg_activity_summary(array $rows): array {
    $groups=[]; $excluded=0;
    foreach($rows as $row) {
        if (!is_array($row)) { $excluded++; continue; }
        $quarter=esg_nonnegative_integer($row['quarter']??null);
        $count=esg_nonnegative_integer($row['count']??null);
        $activity=$row['activity']??null; $unit=$row['unit']??null;
        if ($quarter===false || $quarter<1 || $quarter>4 || $count===false || !is_string($activity) || trim($activity)==='' || !is_string($unit) || trim($unit)==='') {
            $excluded++; continue;
        }
        // Do not combine distinct values even if their labels differ only by spacing.
        $key=json_encode([$quarter,$activity,$unit],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if (!isset($groups[$key])) { $groups[$key]=['quarter'=>$quarter,'activity'=>$activity,'unit'=>$unit,'total'=>0]; }
        if ($count > PHP_INT_MAX-$groups[$key]['total']) { $excluded++; continue; }
        $groups[$key]['total']+=$count;
    }
    $groups=array_values($groups);
    usort($groups,fn($a,$b)=>($a['quarter']<=>$b['quarter']) ?: strcmp($a['activity'],$b['activity']) ?: strcmp($a['unit'],$b['unit']));
    return ['groups'=>$groups,'excluded'=>$excluded];
}

function esg_display_value(mixed $value): string {
    return is_string($value) || is_int($value) || is_float($value) ? (string)$value : '—';
}
function esg_format_integer(int $value): string {
    return preg_replace('/\B(?=(\d{3})+(?!\d))/',',',(string)$value);
}

/** Render the rows actually available in the ESG dataset, without writing to it. */
function render_esg_data(): void {
    $dataset=query("SELECT id,title,department,frequency,updated_on FROM dataset_catalog WHERE slug='esg'")->fetch();
    $rows=[];
    if ($dataset) {
        foreach(query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position,id',[(int)$dataset['id']])->fetchAll() as $record) {
            $payload=json_decode($record['payload'],true);
            $rows[]=is_array($payload)?$payload:[];
        }
    }
    $summary=esg_activity_summary($rows);
    ?>
<section class="guide-block data-widget esg-data-widget" aria-labelledby="esg-data-heading">
<h3 id="esg-data-heading">분기별 활동 데이터</h3>
<?php if (!$dataset): ?>
<p>등록된 ESG 데이터가 없습니다. 자료가 등록되면 이곳에서 확인할 수 있습니다.</p>
<?php else: ?>
<p>공항별 활동 기록을 분기·활동·단위별로 정리했습니다. 아래 수치는 합성 데이터이며, 횟수는 환경 개선량이나 사회적 성과를 뜻하지 않습니다.</p>
<p class="data-api-meta"><?=e($dataset['title'])?> · <?=e($dataset['department'])?> · <?=e($dataset['frequency'])?> 갱신 · 기준일 <?=e($dataset['updated_on'])?> · <?=count($rows)?>개 기록</p>
<h4>분기·활동별 합계</h4>
<div class="table-wrap guide-table data-widget-table"><table><caption class="sr-only">분기와 활동, 같은 단위별 합계</caption><thead><tr><th scope="col">분기</th><th scope="col">활동</th><th scope="col">합계</th><th scope="col">단위</th></tr></thead><tbody>
<?php foreach($summary['groups'] as $group): ?><tr class="esg-summary-row" data-quarter="<?=e((string)$group['quarter'])?>" data-activity="<?=e($group['activity'])?>" data-unit="<?=e($group['unit'])?>" data-total="<?=e((string)$group['total'])?>"><td><?=e((string)$group['quarter'])?>분기</td><td><?=e($group['activity'])?></td><td><?=e(esg_format_integer($group['total']))?></td><td><?=e($group['unit'])?></td></tr><?php endforeach; ?>
<?php if(!$summary['groups']): ?><tr><td colspan="4" class="empty">집계할 수 있는 활동 기록이 없습니다.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if($summary['excluded']): ?><p>분기, 활동, 단위 또는 횟수를 확인할 수 없는 <?=$summary['excluded']?>개 기록은 합계에서 제외했습니다. 아래 원자료에서 확인해 주세요.</p><?php endif; ?>
<h4>공항별 원자료</h4>
<div class="table-wrap guide-table data-widget-table"><table><caption class="sr-only">분기, 공항, 활동, 횟수, 단위 원자료</caption><thead><tr><th scope="col">분기</th><th scope="col">공항</th><th scope="col">활동</th><th scope="col">횟수</th><th scope="col">단위</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr class="esg-source-row"><?php foreach(['quarter','airport','activity','count','unit'] as $field): ?><td><?=e(esg_display_value($row[$field]??null))?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="5" class="empty">등록된 활동 기록이 없습니다.</td></tr><?php endif; ?>
</tbody></table></div>
<div class="data-widget-links"><a class="button button-outline" href="/data.php?dataset=esg">항목 명세와 전체 자료 →</a><a class="button button-outline" href="/data.php?dataset=esg&amp;format=csv">CSV 다운로드 →</a><a class="button button-outline" href="/api/data.php?dataset=esg">JSON API →</a></div>
<?php endif; ?>
</section>
<?php }
