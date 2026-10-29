<?php
declare(strict_types=1);
require getcwd().'/app/views/esg-data.php';
function verify(bool $condition,string $message): void { if(!$condition) { throw new RuntimeException($message); } }
$rows=[
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>3],
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>4],
 ['quarter'=>1,'activity'=>'점검','unit'=>'회차','count'=>2],
 ['quarter'=>2,'activity'=>'점검','unit'=>'건','count'=>5],
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>null],
 ['quarter'=>5,'activity'=>'점검','unit'=>'건','count'=>1],
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>-1],
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>'2.5'],
 ['quarter'=>1,'activity'=>['bad'],'unit'=>'건','count'=>1],
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>true],
];
$out=esg_activity_summary($rows);
verify($out['excluded']===6,'invalid records must be excluded');
verify($out['groups']===[
 ['quarter'=>1,'activity'=>'점검','unit'=>'건','total'=>7],
 ['quarter'=>1,'activity'=>'점검','unit'=>'회차','total'=>2],
 ['quarter'=>2,'activity'=>'점검','unit'=>'건','total'=>5],
], 'grouping must preserve quarter, activity and unit');
verify(esg_activity_summary([])===['groups'=>[],'excluded'=>0], 'empty dataset');
$large=esg_activity_summary([['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>PHP_INT_MAX],['quarter'=>1,'activity'=>'점검','unit'=>'건','count'=>1]]);
verify($large['excluded']===1 && $large['groups'][0]['total']===PHP_INT_MAX,'overflow handling');
verify(str_replace(',','',esg_format_integer(PHP_INT_MAX))===(string)PHP_INT_MAX,'large number formatting must remain exact');
echo "PASS: ESG groups preserve units/quarters and reject invalid values and overflow.\n";
