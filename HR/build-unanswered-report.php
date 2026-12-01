<?php

declare(strict_types=1);

require __DIR__ . '/manual-lib.php';

function readJsonl(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $rows = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $row = json_decode($line, true);
        if (is_array($row)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function plain(string $text): string
{
    $text = str_replace(["\r\n", "\r", "\n"], ' ', $text);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? $text;
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim($text);
}

function thaiWhen(string $iso): string
{
    $ts = strtotime($iso) ?: 0;
    if ($ts <= 0) {
        return '-';
    }
    $months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    return (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . ((int) date('Y', $ts) + 543)
        . ' ' . date('H:i', $ts) . ' น.';
}

function actionLabel(string $action): string
{
    return match ($action) {
        'faq_add' => 'เพิ่มคำถาม',
        'faq_edit' => 'แก้ไขคำถาม',
        'faq_delete' => 'ลบคำถาม',
        default => $action,
    };
}

function reportTable(array $headers, array $rows, array $widths): string
{
    $xml = '<w:tbl><w:tblPr><w:tblW w:w="9360" w:type="dxa"/><w:tblBorders>'
        . '<w:top w:val="single" w:sz="8" w:color="8A6A12"/>'
        . '<w:left w:val="single" w:sz="8" w:color="8A6A12"/>'
        . '<w:bottom w:val="single" w:sz="8" w:color="8A6A12"/>'
        . '<w:right w:val="single" w:sz="8" w:color="8A6A12"/>'
        . '<w:insideH w:val="single" w:sz="4" w:color="C4A35A"/>'
        . '<w:insideV w:val="single" w:sz="4" w:color="C4A35A"/>'
        . '</w:tblBorders></w:tblPr><w:tblGrid>';
    foreach ($widths as $width) {
        $xml .= '<w:gridCol w:w="' . (int) $width . '"/>';
    }
    $xml .= '</w:tblGrid>';
    $renderRow = static function (array $cells, bool $header) use ($widths): string {
        $out = '<w:tr>';
        foreach ($cells as $i => $cell) {
            $width = (int) ($widths[$i] ?? 1400);
            $shd = $header ? '<w:shd w:val="clear" w:fill="FFF4D2"/>' : '';
            $out .= '<w:tc><w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/>' . $shd
                . '<w:vAlign w:val="center"/></w:tcPr>'
                . p((string) $cell, 'left', $header, 32, 40, 40)
                . '</w:tc>';
        }
        return $out . '</w:tr>';
    };
    $xml .= $renderRow($headers, true);
    if ($rows === []) {
        $xml .= $renderRow(array_fill(0, count($headers), '-'), false);
    }
    foreach ($rows as $row) {
        $xml .= $renderRow($row, false);
    }
    return $xml . '</w:tbl>' . p('', 'left', false, 20, 80);
}

function buildReportDocx(string $out, string $body): void
{
    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
        . 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
        . 'xmlns:w14="http://schemas.microsoft.com/office/word/2010/wordml" mc:Ignorable="w14">'
        . '<w:body>' . $body
        . '<w:sectPr>'
        . '<w:headerReference w:type="default" r:id="rIdHeader"/>'
        . '<w:footerReference w:type="default" r:id="rIdFooter"/>'
        . '<w:headerReference w:type="first" r:id="rIdHeaderFirst"/>'
        . '<w:footerReference w:type="first" r:id="rIdFooterFirst"/>'
        . '<w:pgSz w:w="11906" w:h="16838"/>'
        . '<w:pgMar w:top="1134" w:right="851" w:bottom="1134" w:left="1134" w:header="568" w:footer="568" w:gutter="0"/>'
        . '<w:titlePg/>'
        . '<w:pgNumType w:start="1"/>'
        . '</w:sectPr></w:body></w:document>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:docDefaults><w:rPrDefault><w:rPr>'
        . '<w:rFonts w:ascii="TH Sarabun New" w:hAnsi="TH Sarabun New" w:eastAsia="TH Sarabun New" w:cs="TH Sarabun New"/>'
        . '<w:sz w:val="32"/><w:szCs w:val="32"/>'
        . '</w:rPr></w:rPrDefault>'
        . '<w:pPrDefault><w:pPr><w:spacing w:after="140" w:line="276" w:lineRule="auto"/><w:jc w:val="both"/></w:pPr></w:pPrDefault>'
        . '</w:docDefaults></w:styles>';

    $header = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . p('สรุปคำถามที่ไม่พบคำตอบ บันทึกการแก้ไข และผลทดสอบ  |  SCiGENIE', 'right', false, 24, 40)
        . '</w:hdr>';
    $headerFirst = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . p(' ', 'left', false, 20, 0)
        . '</w:hdr>';
    $pageRun = '<w:r>' . rPr(false, 24) . '<w:fldChar w:fldCharType="begin"/></w:r>'
        . '<w:r>' . rPr(false, 24) . '<w:instrText xml:space="preserve"> PAGE </w:instrText></w:r>'
        . '<w:r>' . rPr(false, 24) . '<w:fldChar w:fldCharType="end"/></w:r>';
    $footer = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>'
        . '<w:r>' . rPr(false, 24) . '<w:t>คณะวิทยาศาสตร์ มหาวิทยาลัยขอนแก่น    หน้า </w:t></w:r>'
        . $pageRun
        . '</w:p></w:ftr>';
    $footerFirst = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:p/></w:ftr>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
        . '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
        . '<Override PartName="/word/header2.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
        . '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
        . '<Override PartName="/word/footer2.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';
    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rIdHeader" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
        . '<Relationship Id="rIdHeaderFirst" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header2.xml"/>'
        . '<Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
        . '<Relationship Id="rIdFooterFirst" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer2.xml"/>'
        . '</Relationships>';

    if (is_file($out)) {
        @unlink($out);
    }
    $zip = new ZipArchive();
    if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "cannot create docx\n");
        exit(1);
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->addFromString('word/_rels/document.xml.rels', $docRels);
    $zip->addFromString('word/styles.xml', $styles);
    $zip->addFromString('word/header1.xml', $header);
    $zip->addFromString('word/header2.xml', $headerFirst);
    $zip->addFromString('word/footer1.xml', $footer);
    $zip->addFromString('word/footer2.xml', $footerFirst);
    $zip->close();
}

$root = dirname(__DIR__);
$asks = readJsonl($root . '/data/ask-log.jsonl');
$admins = readJsonl($root . '/data/admin-log.jsonl');

$real = [];
foreach ($asks as $row) {
    if (!empty($row['sample']) || trim((string) ($row['question'] ?? '')) === '') {
        continue;
    }
    $real[] = $row;
}
$unmatched = array_values(array_filter($real, static fn ($row) => empty($row['matched'])));
$matchedCount = count($real) - count($unmatched);

$groups = [];
$byCat = [];
$first = '';
$last = '';
foreach ($unmatched as $row) {
    $question = plain((string) ($row['question'] ?? ''));
    $key = mb_strtolower(preg_replace('/\s+/u', ' ', $question) ?? $question);
    if ($key === '') {
        continue;
    }
    $category = trim((string) ($row['category'] ?? ''));
    if ($category === '') {
        $category = 'ไม่ระบุหมวด';
    }
    $time = (string) ($row['time'] ?? '');
    if ($first === '' || ($time !== '' && $time < $first)) {
        $first = $time;
    }
    if ($time > $last) {
        $last = $time;
    }
    if (!isset($groups[$key])) {
        $groups[$key] = ['question' => $question, 'category' => $category, 'count' => 0, 'last' => $time];
    }
    $groups[$key]['count']++;
    if ($time >= (string) $groups[$key]['last']) {
        $groups[$key]['last'] = $time;
        $groups[$key]['category'] = $category;
        $groups[$key]['question'] = $question;
    }
    $byCat[$category] = ($byCat[$category] ?? 0) + 1;
}
$groupList = array_values($groups);
usort($groupList, static function (array $a, array $b): int {
    return $b['count'] <=> $a['count'] ?: strcmp((string) $b['last'], (string) $a['last']);
});
arsort($byCat);

$faqChanges = [];
foreach ($admins as $row) {
    $action = (string) ($row['action'] ?? '');
    if (!in_array($action, ['faq_add', 'faq_edit', 'faq_delete'], true)) {
        continue;
    }
    $detail = (array) ($row['detail'] ?? []);
    $faqChanges[] = $row + ['_detail' => $detail];
}
usort($faqChanges, static fn ($a, $b) => strcmp((string) ($a['time'] ?? ''), (string) ($b['time'] ?? '')));

$rate = count($real) > 0 ? (int) round($matchedCount * 100 / count($real)) : 0;
$missRate = count($real) > 0 ? (int) round(count($unmatched) * 100 / count($real)) : 0;

$body = '';
$body .= p('คณะวิทยาศาสตร์ มหาวิทยาลัยขอนแก่น', 'center', false, 32, 40);
$body .= p('SCiGENIE', 'center', true, 40, 40);
$body .= p('สรุปรายการคำถามที่ไม่พบคำตอบ', 'center', true, 44, 40);
$body .= p('บันทึกการแก้ไข และผลทดสอบ', 'center', true, 40, 80);
$body .= p('จัดทำวันที่ 18 ตุลาคม 2569', 'center', false, 32, 80);
$body .= p('เอกสารนี้จัดทำโดยอ่านไฟล์บันทึกคำถามและไฟล์บันทึกการใช้งานระบบที่มีอยู่ในเครื่องเท่านั้น ไม่ได้เชื่อมต่อเพื่อเพิ่ม แก้ไข หรือลบข้อมูลในฐานข้อมูล', 'both', false, 32, 200);

$body .= p('1. ภาพรวม', 'left', true, 36, 80, 200);
$body .= p('ช่วงข้อมูลคำถามจริงอยู่ระหว่าง ' . thaiWhen($first) . ' ถึง ' . thaiWhen($last) . ' รวม ' . count($real) . ' ครั้ง ระบบตอบได้ ' . $matchedCount . ' ครั้ง (ร้อยละ ' . $rate . ') และไม่พบคำตอบ ' . count($unmatched) . ' ครั้ง (ร้อยละ ' . $missRate . ') เมื่อจัดกลุ่มข้อความที่ซ้ำกัน เหลือ ' . count($groupList) . ' รายการ', 'both');

$catRows = [];
$i = 1;
foreach ($byCat as $category => $count) {
    $catRows[] = [(string) $i++, $category, (string) $count];
}
$body .= p('จำนวนครั้งที่ไม่พบคำตอบ แยกตามหมวด', 'left', true, 32, 80, 120);
$body .= reportTable(['ลำดับ', 'หมวด', 'จำนวนครั้ง'], $catRows, [900, 6460, 2000]);

$body .= p('2. รายการคำถามที่ไม่พบคำตอบ', 'left', true, 36, 80, 200);
$body .= p('เรียงจากรายการที่ถูกถามบ่อยที่สุด หมวด «ไม่ระบุหมวด» หมายถึงผู้ใช้ไม่ได้เลือกหมวดตอนถาม', 'both');
$questionRows = [];
foreach ($groupList as $n => $item) {
    $questionRows[] = [
        (string) ($n + 1),
        (string) $item['category'],
        (string) $item['question'],
        (string) $item['count'],
        thaiWhen((string) $item['last']),
    ];
}
$body .= reportTable(
    ['ลำดับ', 'หมวด', 'คำถามที่ผู้ใช้พิมพ์', 'ครั้ง', 'ถามล่าสุด'],
    $questionRows,
    [700, 1700, 4560, 700, 1700]
);

$body .= p('3. บันทึกการแก้ไขคลังคำถาม', 'left', true, 36, 80, 200);
$body .= p('บันทึกนี้มาจากประวัติการใช้งานระบบ มีการเพิ่มคำถาม ' . count(array_filter($faqChanges, static fn ($row) => ($row['action'] ?? '') === 'faq_add')) . ' รายการ แก้ไข ' . count(array_filter($faqChanges, static fn ($row) => ($row['action'] ?? '') === 'faq_edit')) . ' รายการ และลบ ' . count(array_filter($faqChanges, static fn ($row) => ($row['action'] ?? '') === 'faq_delete')) . ' รายการ เรียงจากรายการเก่าไปหารายการใหม่', 'both');
$changeRows = [];
foreach ($faqChanges as $n => $row) {
    $detail = (array) $row['_detail'];
    $name = trim((string) ($row['admin_name'] ?? ''));
    if ($name === '') {
        $name = (string) ($row['admin_email'] ?? '-');
    }
    $changeRows[] = [
        (string) ($n + 1),
        thaiWhen((string) ($row['time'] ?? '')),
        $name,
        actionLabel((string) ($row['action'] ?? '')),
        trim((string) ($detail['category'] ?? '')) !== '' ? (string) $detail['category'] : '-',
        plain((string) ($detail['question'] ?? '-')),
    ];
}
$body .= reportTable(
    ['ลำดับ', 'เมื่อ', 'ผู้แก้ไข', 'การกระทำ', 'หมวด', 'คำถาม'],
    $changeRows,
    [650, 1500, 1600, 1100, 1600, 2910]
);

$body .= p('4. ผลทดสอบชุดคำถามมาตรฐาน', 'left', true, 36, 80, 200);
$body .= p('ทดสอบด้วยชุดคำถามในเครื่องมือทดสอบมาตรฐาน เมื่อวันที่ 18 ตุลาคม 2569 กับคลังคำถามท้องถิ่นจำนวน 146 รายการ การทดสอบอ่านข้อมูลคลังคำถามอย่างเดียว และไม่ได้บันทึกดัชนีความหมายหรือแก้ไขฐานข้อมูล บริการตรวจความเหมาะสมของคำตอบตอบว่าโมเดลไม่ถูกต้อง ผลด้านล่างจึงมาจากการจับคู่ของระบบเอง ตอบได้ 7 จาก 7 ข้อ และทุกข้ออยู่ในระดับความเชื่อมั่นสูง', 'both');
$body .= reportTable(
    ['หมวด', 'คำถามทดสอบ', 'ผล', 'คะแนน', 'รายการที่ระบบจับได้'],
    [
        ['ทั่วไป', 'คณะอยู่ที่ไหน', 'ตอบได้', '84', 'ที่อยู่คณะวิทยาศาสตร์'],
        ['ทั่วไป', 'เบอร์โทร', 'ตอบได้', '130', 'เบอร์โทร, email'],
        ['ทั่วไป', 'สวัสดี', 'ตอบได้', '84', 'ข้อความทักทายของระบบ'],
        ['ลงทะเบียน', 'ค่าเทอมเท่าไหร่', 'ตอบได้', '127', 'ค่าเทอมของโครงการ วมว.'],
        ['การสอบ', 'ใส่ชุดอะไรไปสอบ', 'ตอบได้', '84', 'การแต่งกายเข้าสอบ'],
        ['รับเข้านักศึกษา', 'พสวท เปิดรับสมัครเมื่อไหร่', 'ตอบได้', '161', 'โครงการ พสวท. รอบที่ 1.2'],
        ['สวัสดิการนักศึกษา', 'ย้ายสิทธิบัตรทอง', 'ตอบได้', '92', 'การรักษาพยาบาลของนักศึกษามหาวิทยาลัยขอนแก่น'],
    ],
    [1600, 2100, 900, 800, 3960]
);
$body .= p('ข้อที่ควรตรวจเนื้อหาคือ «ค่าเทอมเท่าไหร่» ในหมวดลงทะเบียน ระบบจับได้รายการค่าเทอมของโครงการ วมว. ไม่ใช่รายการค่าธรรมเนียมการศึกษาของนักศึกษาปกติ ทั้งที่ในคลังมีรายการค่าธรรมเนียมของหมวดลงทะเบียนอยู่แล้ว', 'both');

$out = __DIR__ . '/SCiGENIE-สรุปคำถามที่ไม่พบคำตอบ-บันทึกการแก้ไข-และผลทดสอบ.docx';
buildReportDocx($out, $body);
echo 'questions=' . count($questionRows) . PHP_EOL;
echo 'changes=' . count($changeRows) . PHP_EOL;
echo 'file=' . $out . PHP_EOL;
echo 'size=' . filesize($out) . PHP_EOL;
