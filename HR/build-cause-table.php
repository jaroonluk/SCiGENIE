<?php

declare(strict_types=1);

require __DIR__ . '/manual-lib.php';

function readUnmatched(): array
{
    $path = dirname(__DIR__) . '/data/ask-log.jsonl';
    $rows = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $row = json_decode($line, true);
        if (!is_array($row) || !empty($row['sample']) || trim((string) ($row['question'] ?? '')) === '') {
            continue;
        }
        if (!empty($row['matched'])) {
            continue;
        }
        $q = preg_replace('/\s+/u', ' ', trim((string) $row['question'])) ?? '';
        $cat = trim((string) ($row['category'] ?? ''));
        $rows[] = ['category' => $cat === '' ? 'ไม่ระบุหมวด' : $cat, 'question' => $q];
    }
    return $rows;
}

function reportTable(array $headers, array $rows, array $widths, int $tableWidth): string
{
    $xml = '<w:tbl><w:tblPr><w:tblW w:w="' . $tableWidth . '" w:type="dxa"/><w:tblBorders>'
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
            $width = (int) ($widths[$i] ?? 2000);
            $shd = $header ? '<w:shd w:val="clear" w:fill="FFF4D2"/>' : '';
            $out .= '<w:tc><w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/>' . $shd
                . '<w:vAlign w:val="center"/></w:tcPr>'
                . p((string) $cell, 'left', $header, 32, 40, 40)
                . '</w:tc>';
        }
        return $out . '</w:tr>';
    };
    $xml .= $renderRow($headers, true);
    foreach ($rows as $row) {
        $xml .= $renderRow($row, false);
    }
    return $xml . '</w:tbl>' . p('', 'left', false, 20, 80);
}

function buildCauseDocx(string $out, string $body): void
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
        . '<w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>'
        . '<w:pgMar w:top="851" w:right="851" w:bottom="851" w:left="851" w:header="454" w:footer="454" w:gutter="0"/>'
        . '<w:pgNumType w:start="1"/>'
        . '</w:sectPr></w:body></w:document>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:docDefaults><w:rPrDefault><w:rPr>'
        . '<w:rFonts w:ascii="TH Sarabun New" w:hAnsi="TH Sarabun New" w:eastAsia="TH Sarabun New" w:cs="TH Sarabun New"/>'
        . '<w:sz w:val="32"/><w:szCs w:val="32"/>'
        . '</w:rPr></w:rPrDefault></w:docDefaults></w:styles>';
    $header = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . p('การจำแนกสาเหตุที่ระบบตอบคำถามไม่ได้  |  SCiGENIE', 'right', false, 24, 40)
        . '</w:hdr>';
    $pageRun = '<w:r>' . rPr(false, 24) . '<w:fldChar w:fldCharType="begin"/></w:r>'
        . '<w:r>' . rPr(false, 24) . '<w:instrText xml:space="preserve"> PAGE </w:instrText></w:r>'
        . '<w:r>' . rPr(false, 24) . '<w:fldChar w:fldCharType="end"/></w:r>';
    $footer = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>'
        . '<w:r>' . rPr(false, 24) . '<w:t>คณะวิทยาศาสตร์ มหาวิทยาลัยขอนแก่น    หน้า </w:t></w:r>'
        . $pageRun . '</w:p></w:ftr>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
        . '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
        . '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';
    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rIdHeader" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
        . '<Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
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
    $zip->addFromString('word/footer1.xml', $footer);
    $zip->close();
}

$labels = [
    'KB' => 'ไม่มีข้อมูลในคลังความรู้',
    'WORD' => 'รูปแบบคำถามแตกต่างจากมาตรฐาน',
    'UNCLEAR' => 'คำถามไม่ชัดเจนหรือไม่ระบุหมวด',
    'SPELL' => 'การสะกดผิดหรือใช้คำย่อ',
    'MULTI' => 'คำถามหลายประเด็น',
    'OLD' => 'ข้อมูลไม่เป็นปัจจุบัน',
    'MECH' => 'ข้อจำกัดของกลไกค้นหา',
    'OTHER' => 'อื่น ๆ หรือยังระบุสาเหตุไม่ได้',
];

// One primary cause per unmatched turn, in log order. Indexes are 1-based.
$cause = [
    1 => 'KB', 2 => 'KB', 3 => 'SPELL', 4 => 'UNCLEAR', 5 => 'MECH', 6 => 'WORD', 7 => 'UNCLEAR', 8 => 'SPELL',
    9 => 'WORD', 10 => 'WORD', 11 => 'KB', 12 => 'KB', 13 => 'UNCLEAR', 14 => 'WORD', 15 => 'MULTI', 16 => 'UNCLEAR',
    17 => 'OTHER', 18 => 'OTHER', 19 => 'OTHER', 20 => 'UNCLEAR', 21 => 'OTHER', 22 => 'OTHER', 23 => 'OTHER', 24 => 'OTHER',
    25 => 'OLD', 26 => 'OTHER', 27 => 'OTHER', 28 => 'OTHER', 29 => 'OTHER', 30 => 'WORD', 31 => 'KB', 32 => 'WORD',
    33 => 'OTHER', 34 => 'OTHER', 35 => 'UNCLEAR', 36 => 'OTHER', 37 => 'KB', 38 => 'SPELL', 39 => 'SPELL', 40 => 'WORD',
    41 => 'KB', 42 => 'SPELL', 43 => 'SPELL', 44 => 'SPELL', 45 => 'UNCLEAR', 46 => 'KB', 47 => 'OTHER', 48 => 'KB',
    49 => 'OTHER', 50 => 'UNCLEAR', 51 => 'OTHER', 52 => 'OTHER', 53 => 'MULTI', 54 => 'UNCLEAR', 55 => 'MULTI', 56 => 'OTHER',
    57 => 'OTHER', 58 => 'UNCLEAR', 59 => 'KB', 60 => 'OLD', 61 => 'UNCLEAR', 62 => 'OTHER', 63 => 'OTHER', 64 => 'OTHER',
    65 => 'KB', 66 => 'KB', 67 => 'UNCLEAR', 68 => 'KB', 69 => 'KB', 70 => 'KB', 71 => 'OTHER', 72 => 'OTHER',
    73 => 'KB', 74 => 'OTHER', 75 => 'KB', 76 => 'KB', 77 => 'KB', 78 => 'OTHER', 79 => 'UNCLEAR', 80 => 'OTHER',
    81 => 'OTHER', 82 => 'OTHER', 83 => 'KB', 84 => 'UNCLEAR', 85 => 'MULTI', 86 => 'MULTI', 87 => 'MULTI', 88 => 'KB',
    89 => 'KB', 90 => 'MULTI', 91 => 'KB', 92 => 'KB', 93 => 'KB', 94 => 'OTHER', 95 => 'OTHER', 96 => 'OTHER',
    97 => 'OTHER', 98 => 'KB', 99 => 'WORD', 100 => 'WORD', 101 => 'SPELL', 102 => 'KB', 103 => 'WORD', 104 => 'UNCLEAR',
    105 => 'KB', 106 => 'MULTI', 107 => 'UNCLEAR', 108 => 'KB', 109 => 'WORD', 110 => 'OTHER', 111 => 'OTHER', 112 => 'OTHER',
    113 => 'KB', 114 => 'OTHER', 115 => 'UNCLEAR', 116 => 'WORD', 117 => 'UNCLEAR', 118 => 'KB', 119 => 'UNCLEAR', 120 => 'OTHER',
    121 => 'OTHER', 122 => 'OTHER', 123 => 'OTHER', 124 => 'OTHER', 125 => 'UNCLEAR', 126 => 'OTHER', 127 => 'OTHER', 128 => 'OTHER',
];

$items = readUnmatched();
if (count($items) !== 128 || count($cause) !== 128) {
    fwrite(STDERR, 'count mismatch items=' . count($items) . ' causes=' . count($cause) . PHP_EOL);
    exit(1);
}

$counts = array_fill_keys(array_keys($labels), 0);
foreach ($cause as $code) {
    $counts[$code]++;
}
if (array_sum($counts) !== 128) {
    fwrite(STDERR, "sum not 128\n");
    exit(1);
}

$raw = [];
foreach ($counts as $code => $n) {
    $raw[$code] = $n * 100 / 128;
}
$floored = [];
$remainders = [];
foreach ($raw as $code => $pct) {
    $floored[$code] = floor($pct * 10) / 10;
    $remainders[$code] = $pct - $floored[$code];
}
$used = array_sum($floored);
$need = (int) round((100 - $used) * 10);
arsort($remainders);
foreach (array_keys($remainders) as $code) {
    if ($need <= 0) {
        break;
    }
    $floored[$code] = round($floored[$code] + 0.1, 1);
    $need--;
}

$order = ['KB', 'WORD', 'UNCLEAR', 'SPELL', 'MULTI', 'OLD', 'MECH', 'OTHER'];
$summary = [];
foreach ($order as $code) {
    $summary[] = [$labels[$code], (string) $counts[$code], number_format($floored[$code], 1)];
}
$summary[] = ['รวม', '128', '100.0'];

$body = '';
$body .= p('คณะวิทยาศาสตร์ มหาวิทยาลัยขอนแก่น', 'center', false, 32, 40);
$body .= p('SCiGENIE', 'center', true, 40, 40);
$body .= p('การจำแนกสาเหตุที่ระบบตอบคำถามไม่ได้', 'center', true, 44, 80);
$body .= p('จัดทำวันที่ 18 ตุลาคม 2569', 'center', false, 32, 120);
$body .= p('จำแนกคำถามจริงที่ระบบตอบไม่ได้ 128 ครั้ง จากบันทึกระหว่างวันที่ 15 สิงหาคม 2569 ถึง 17 ตุลาคม 2569 แต่ละครั้งมีสาเหตุหลักหนึ่งประเภท จึงนับรวมได้ 128 ครั้งโดยไม่ซ้ำ การตรวจนี้อ่านบันทึกและคลังคำถามอย่างเดียว ไม่ได้แก้ไขฐานข้อมูล', 'both');
$body .= p('เกณฑ์การเลือกสาเหตุหลัก พิจารณาจากเนื้อหาของคำถามเทียบกับคลังที่มีอยู่ ถ้าข้อความไม่ใช่คำถาม ให้จัดเป็นอื่น ๆ ถ้าสะกดผิดหรือใช้คำย่อจนจับเรื่องไม่ได้ ให้จัดเป็นการสะกดผิด ถ้าข้อความเดียวถามหลายเรื่อง ให้จัดเป็นคำถามหลายประเด็น ถ้าเรื่องนั้นมีในคลังแต่ผู้ใช้ถามคนละถ้อยคำ ให้จัดเป็นรูปแบบคำถามแตกต่างจากมาตรฐาน ถ้าเรื่องชัดและคลังยังไม่มี ให้จัดเป็นไม่มีข้อมูลในคลัง แม้ผู้ใช้จะไม่ได้เลือกหมวด การไม่ได้เลือกหมวดอย่างเดียวจึงไม่ถูกใช้เป็นสาเหตุหลักของทุกครั้งที่ช่องหมวดว่าง', 'both');
$body .= reportTable(
    ['ประเภทสาเหตุ', 'จำนวนครั้ง', 'ร้อยละของ 128 ครั้ง'],
    $summary,
    [8600, 2800, 3500],
    14900
);
$body .= p('ภาคผนวก รายการจำแนกทั้ง 128 ครั้ง', 'left', true, 36, 80, 200);
$detail = [];
foreach ($items as $i => $item) {
    $n = $i + 1;
    $q = $item['question'];
    if (mb_strlen($q) > 180) {
        $q = mb_substr($q, 0, 177) . '...';
    }
    $detail[] = [(string) $n, $item['category'], $q, $labels[$cause[$n]]];
}
$body .= reportTable(
    ['ลำดับ', 'หมวด', 'คำถาม', 'สาเหตุหลัก'],
    $detail,
    [800, 2800, 7300, 4000],
    14900
);

$out = __DIR__ . '/SCiGENIE-จำแนกสาเหตุที่ระบบตอบคำถามไม่ได้.docx';
buildCauseDocx($out, $body);
foreach ($order as $code) {
    echo $labels[$code] . "\t" . $counts[$code] . "\t" . number_format($floored[$code], 1) . PHP_EOL;
}
echo 'file=' . $out . PHP_EOL;
echo 'size=' . filesize($out) . PHP_EOL;
