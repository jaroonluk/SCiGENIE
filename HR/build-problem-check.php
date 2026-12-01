<?php

declare(strict_types=1);

require __DIR__ . '/manual-lib.php';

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
                . p((string) $cell, 'left', $header, 32, 60, 60)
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

function buildLandscapeDocx(string $out, string $body): void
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
        . '<w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>'
        . '<w:pgMar w:top="851" w:right="851" w:bottom="851" w:left="851" w:header="454" w:footer="454" w:gutter="0"/>'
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
        . p('ผลการตรวจสอบตารางปัญหาการตอบคำถาม  |  SCiGENIE', 'right', false, 24, 40)
        . '</w:hdr>';
    $headerFirst = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:p/></w:hdr>';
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

$rows = [
    [
        '1. คลังความรู้ไม่มีคำตอบในเรื่องที่ถาม',
        'เกิดจริง จากบันทึกคำถามจริง 128 ครั้งที่ไม่พบคำตอบ มีประเด็นที่ยังไม่มีในคลัง เช่น ชื่อคณบดี วันเปิดเทอม แนวทางทำงานหลังเรียนจบ และทางไปห้องเรียน',
        'รวบรวมคำตอบจากหน่วยงานเจ้าของเรื่อง ตรวจความถูกต้อง แล้วเพิ่มเป็นคำถามในคลัง พร้อมคำสำคัญตามสำนวนที่ผู้ใช้พิมพ์จริง',
        'ยังไม่ได้เพิ่มคำตอบเหล่านี้ จึงยังไม่มีผลทดสอบซ้ำ ข้อนี้เป็นช่องว่างของคลังความรู้',
    ],
    [
        '2. ผู้ใช้ใช้ถ้อยคำคนละแบบกับหัวข้อในคลัง',
        'ระบบมีคำพ้องความหมายและคำสำคัญอยู่แล้ว และตัดคำลงท้าย เช่น ค่ะ ครับ ไหม ก่อนจับคู่ สำนวนพูดในชุดทดสอบมาตรฐานจึงจับคู่ได้',
        'เพิ่มคำสำคัญหรือคำพ้องเฉพาะสำนวนที่บันทึกว่ายังตอบไม่ได้ แล้วตรวจว่าคำพ้องใหม่ไม่ดึงคำตอบผิดเรื่อง',
        'ชุดทดสอบมาตรฐาน 7 ข้อตอบได้ครบ สำนวนพูดในชุดนี้ผ่านแล้ว ยังไม่ได้เทียบก่อน–หลังสำหรับสำนวนที่อยู่นอกชุดทดสอบ',
    ],
    [
        '3. ผู้ใช้ไม่ได้เลือกหมวด หรือข้อความไม่ใช่คำถาม',
        'ใน 128 ครั้งที่ไม่พบคำตอบ มี 90 ครั้งที่ไม่ได้ระบุหมวด เมื่อยังไม่มั่นใจและยังไม่เลือกหมวด ระบบจะขอให้เลือกหมวดก่อน ถ้าเลือกหมวดแล้วแต่คำตอบอยู่หมวดอื่น ระบบค้นข้ามหมวดได้อยู่แล้ว บันทึกยังมีข้อความขอบคุณและอิโมจิซึ่งไม่ใช่คำถาม เช่น ขอบคุณครับ 4 ครั้ง และ 🙏 3 ครั้ง',
        'แยกข้อความที่ไม่ใช่คำถามออกจากสถิติ สำหรับคำถามจริงที่ไม่ได้เลือกหมวด ให้ตอบได้เมื่อคะแนนถึงระดับที่เชื่อถือได้ และขอให้เลือกหมวดเมื่อคะแนนยังไม่พอ',
        'สาเหตุหลักจากบันทึกคือไม่ได้เลือกหมวด การค้นข้ามหมวดมีอยู่ในระบบแล้วเมื่อผู้ใช้เลือกหมวดไว้',
    ],
    [
        '4. คำถามสะกดผิด',
        'ระบบยังไม่มีตัวตรวจคำสะกดภาษาไทยโดยเฉพาะ มีการเทียบข้อความใกล้เคียงสำหรับคำสำคัญที่ยาวตั้งแต่ 5 ตัวอักษร และการเทียบหัวข้อคำถาม คำที่สะกดผิดมากจึงอาจจับคู่ไม่ได้',
        'เก็บตัวอย่างสะกดผิดจากบันทึกจริงก่อน แล้วเพิ่มคำสำคัญของรูปที่ผู้ใช้พิมพ์บ่อย ยังไม่ใส่ตัวตรวจสะกดทั้งระบบ',
        'ยังไม่มีชุดทดสอบคำสะกดผิด จึงยังไม่ทราบจำนวนที่ไม่พบคำตอบเพราะสะกดผิด ตัวอย่างในบันทึกเช่น เกียรติบัติ และคำว่า คอส ยังไม่ถูกแยกเป็นบททดสอบ',
    ],
    [
        '5. ข้อความเดียวมีหลายประเด็น',
        'ระบบให้คะแนนทั้งข้อความเป็นคำถามเดียว ไม่ได้แยกเป็นหลายคำถาม ในบันทึกมีข้อความยาวตั้งแต่ 80 ตัวอักษร 12 ครั้ง บางข้อความเล่าเหตุการณ์แล้วถามมากกว่าหนึ่งเรื่อง',
        'เมื่อคะแนนไม่ถึงเกณฑ์ ให้บอกผู้ใช้ให้ถามทีละเรื่อง พร้อมตัวอย่างคำถามที่ระบบตอบได้ ยังไม่แยกประโยคอัตโนมัติทั้งระบบ',
        'ยังไม่ได้ทดสอบชุดคำถามหลายประเด็นหลังปรับข้อความตอบกลับ ข้อนี้ยังเป็นข้อจำกัดของวิธีจับคู่ปัจจุบัน',
    ],
    [
        '6. ข้อมูลในคลังไม่เป็นปัจจุบัน',
        'เป็นความเสี่ยงเมื่อประกาศ วันรับสมัคร หรือกิจกรรมเปลี่ยนตามเวลา บันทึกคำถามที่ไม่พบคำตอบยังไม่พอจะสรุปว่าตอบไม่ได้เพราะข้อมูลเก่า',
        'ให้หน่วยงานเจ้าของเรื่องตรวจคำตอบเป็นรอบ โดยเฉพาะข่าวและวันรับสมัคร แล้วแก้ไขรายการเดิม',
        'ยังไม่มีผลตรวจว่าคำตอบที่ระบบส่งผิดจากประกาศล่าสุด จึงยังไม่นับเป็นสาเหตุหลักของรายการที่ไม่พบคำตอบ',
    ],
    [
        '7. จับคู่ไม่ได้เพราะเกณฑ์คะแนน หรือจับคู่ได้แต่ผิดเรื่อง',
        'คะแนนต่ำกว่า 12 ระบบไม่ตอบ ถ้ายังไม่เลือกหมวดและคะแนนยังไม่ถึง 22 ระบบขอให้เลือกหมวดก่อน ชุดทดสอบมาตรฐานได้ 84 ถึง 161 คะแนน จึงผ่านเกณฑ์ ข้อที่ต้องระวังคือ «ค่าเทอมเท่าไหร่» ในหมวดลงทะเบียน ได้ 127 คะแนน แต่จับค่าเทอมของโครงการ วมว. ไม่ใช่ค่าธรรมเนียมของนักศึกษาปกติ',
        'ไม่ลดเกณฑ์จากผลชุดทดสอบนี้ ให้แยกคำสำคัญของค่าเทอมโครงการ วมว. ออกจากค่าธรรมเนียมการศึกษาปกติ แล้วทดสอบคำถามเดิมซ้ำ',
        'ตอบได้ 7 จาก 7 ข้อ ในชุดทดสอบมาตรฐาน มี 1 ข้อที่ผ่านเกณฑ์แต่เนื้อหาไม่ตรงเรื่อง ยังไม่ได้ทดสอบซ้ำหลังแยกคำสำคัญ',
    ],
];

$body = '';
$body .= p('คณะวิทยาศาสตร์ มหาวิทยาลัยขอนแก่น', 'center', false, 32, 40);
$body .= p('SCiGENIE', 'center', true, 40, 40);
$body .= p('ผลการตรวจสอบตารางปัญหาการตอบคำถาม', 'center', true, 44, 80);
$body .= p('จัดทำวันที่ 18 ตุลาคม 2569', 'center', false, 32, 120);
$body .= p('ตรวจจากวิธีจับคู่คำถามของระบบ บันทึกคำถามจริงระหว่างวันที่ 15 สิงหาคม 2569 ถึง 17 ตุลาคม 2569 และผลชุดทดสอบมาตรฐานวันที่ 18 ตุลาคม 2569 การตรวจนี้อ่านข้อมูลอย่างเดียว ไม่ได้แก้ไขฐานข้อมูล', 'both');
$body .= p('ตารางเดิมใช้ได้เป็นโครงปัญหา แต่บางแถวยังไม่ตรงกับระบบที่เป็นอยู่ คอลัมน์สุดท้ายเดิมระบุว่ายังรอทดสอบ ทั้งที่บันทึกและชุดทดสอบมีผลให้ลงได้แล้ว ตารางด้านล่างจึงปรับสาเหตุ วิธีดำเนินการ และผลตรวจให้ตรงกับข้อมูลที่มี', 'both');
$body .= reportTable(
    ['ปัญหาที่ตรวจแล้ว', 'สาเหตุที่ตรวจพบ', 'วิธีดำเนินการที่เหมาะสม', 'ผลที่ตรวจได้'],
    $rows,
    [3200, 3900, 3900, 3900],
    14900
);
$body .= p('สรุปสิ่งที่ปรับจากตารางเดิม', 'left', true, 36, 80, 160);
$body .= p('ข้อ 1 คงไว้ว่าเป็นช่องว่างของคลังความรู้ และระบุตัวอย่างจากบันทึกจริง', 'both', false, 32, 80);
$body .= p('ข้อ 2 กลไกคำพ้องความหมายและคำสำคัญมีอยู่แล้ว งานที่เหลือคือเพิ่มเฉพาะสำนวนที่ยังตอบไม่ได้', 'both', false, 32, 80);
$body .= p('ข้อ 3 สาเหตุหลักคือไม่ได้เลือกหมวด มี 90 ครั้งจาก 128 ครั้ง การค้นข้ามหมวดมีแล้วเมื่อผู้ใช้เลือกหมวดไว้ และมีข้อความขอบคุณกับอิโมจิปนอยู่ในรายการที่ไม่พบคำตอบ', 'both', false, 32, 80);
$body .= p('ข้อ 4 ยังไม่มีตัวตรวจคำสะกดภาษาไทย และยังไม่มีชุดทดสอบคำสะกดผิด จึงยังไม่สรุปขนาดของปัญหาข้อนี้', 'both', false, 32, 80);
$body .= p('ข้อ 5 ระบบยังให้คะแนนทั้งข้อความเป็นคำถามเดียว มีข้อความยาว 12 ครั้งในบันทึก', 'both', false, 32, 80);
$body .= p('ข้อ 6 ยังไม่พบหลักฐานจากบันทึกว่ารายการที่ไม่พบคำตอบเกิดจากข้อมูลเก่า จึงยังไม่ถือเป็นสาเหตุหลัก', 'both', false, 32, 80);
$body .= p('ข้อ 7 เกณฑ์คะแนนไม่ใช่สาเหตุที่ชุดทดสอบมาตรฐานตอบไม่ได้ เพราะได้ 84 ถึง 161 คะแนน ข้อที่ต้องแก้คือ «ค่าเทอมเท่าไหร่» จับได้ค่าเทอมของโครงการ วมว.', 'both', false, 32, 80);

$out = __DIR__ . '/SCiGENIE-ผลการตรวจสอบตารางปัญหาการตอบคำถาม.docx';
buildLandscapeDocx($out, $body);
echo 'rows=' . count($rows) . PHP_EOL;
echo 'file=' . $out . PHP_EOL;
echo 'size=' . filesize($out) . PHP_EOL;
