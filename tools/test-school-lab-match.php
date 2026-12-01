<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$lab = [
    'id' => '101',
    'category' => 'บริการวิชาการ',
    'question' => 'ข้อมูลในการนำนักเรียนไปทำ lab วิทยาศาสตร์',
    'keyword' => 'ข้อมูล, นำนักเรียน, lab วิทยาศาสตร์',
    'keyword_back' => 'ข้อมูลในการนำนักเรียนไปทำ lab',
    'answer' => 'สวัสดีค่ะ รายละเอียดหัวข้อให้โรงเรียนเลือกนะคะ ขอรายชื่อนร. (Excel) จำนวนนร. ชื่อ-เบอร์โทรผู้ติดต่อ และ โปรดระบุวันที่ต้องการเข้าศึกษา Lab ค่ะ  https://sc.kku.ac.th/school-lab/',
];
$grade = [
    'id' => '900',
    'category' => 'การสอบ',
    'question' => 'ตรวจสอบระดับคะแนน (ตรวจสอบเกรด)',
    'keyword' => 'ตรวจสอบคะแนน, ตรวจสอบเกรด, เกรด',
    'keyword_back' => 'ตรวจคะแนน',
    'answer' => 'ตรวจสอบระดับคะแนนผ่านระบบใบคำร้องออนไลน์ ได้ที่ https://e.sc.kku.ac.th/formonline/ ชำระค่าธรรมเนียม 100 บาทต่อรายวิชา ติดต่อคุณฐิติมา พรหมจักร์ เบอร์โทรศัพท์ 043-009-700 ต่อ 44517 หรือโทรศัพท์มือถือ 09-1421-0065',
];

$m = new Matcher();
$q = 'ติดต่อ เพื่อขออนุญาตนำนักเรียนเข้าทำ Lab ครับ';
$r = $m->ask([$lab, $grade], $q, '');
$title = $r['matched'] ? (string) ($r['item']['question'] ?? '') : 'NO MATCH';
echo ($r['matched'] ? 'YES' : 'NO') . ' | ' . $title . ' | score=' . (string) ($r['item']['score'] ?? '') . PHP_EOL;
echo 'hits=' . implode(',', (array) ($r['item']['matched_keywords'] ?? [])) . PHP_EOL;

$ok = $r['matched'] && str_contains($title, 'นำนักเรียน');

$sheet = new SheetService();
$faqs = $sheet->all();
if ($faqs !== []) {
    $live = $m->ask($faqs, $q, '');
    $liveTitle = $live['matched'] ? (string) ($live['item']['question'] ?? '') : 'NO MATCH';
    echo 'live ' . ($live['matched'] ? 'YES' : 'NO') . ' | ' . $liveTitle . PHP_EOL;
    $ok = $ok && $live['matched'] && (str_contains($liveTitle, 'นำนักเรียน') || str_contains($liveTitle, 'แลป') || str_contains($liveTitle, 'lab'));
}

exit($ok ? 0 : 1);
