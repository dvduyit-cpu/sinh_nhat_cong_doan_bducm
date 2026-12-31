<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

$book = new Spreadsheet();
$sheet = $book->getActiveSheet();
$sheet->setTitle('Thành viên');
$sheet->fromArray([
    ['Họ tên', 'Đơn vị', 'Ngày', 'Tháng', 'Năm sinh', 'Email', 'Giới tính'],
    ['Nguyễn Văn A', 'Phòng Hành chính', 26, 11, 1990, '', 'Nam'],
    ['Trần Thị B', 'Trung tâm Ngoại ngữ và Tin học', 12, 12, 1995, '', 'Nữ'],
]);
$sheet->getStyle('A1:G1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle('A1:G1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0756B3');
$sheet->getRowDimension(1)->setRowHeight(30);
$sheet->getStyle('A2:G3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEDF4FF');
foreach (['A'=>28, 'B'=>40, 'C'=>12, 'D'=>12, 'E'=>15, 'F'=>38, 'G'=>15] as $column => $width) {
    $sheet->getColumnDimension($column)->setWidth($width);
}
$sheet->freezePane('A2');
$sheet->setAutoFilter('A1:G3');
$validation = $sheet->getCell('G2')->getDataValidation();
$validation->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
    ->setFormula1('"Nam,Nữ,Khác"')->setSqref('G2:G5001');
$guide = $book->createSheet()->setTitle('Hướng dẫn');
$guide->fromArray([
    ['Nhập thành viên bằng Excel'],
    ['Thay hai dòng minh họa ở trang Thành viên bằng dữ liệu thật.'],
    ['Họ tên, Ngày và Tháng là bắt buộc. Các cột khác có thể để trống.'],
    ['Email dùng để nhận thiệp sinh nhật và thông báo nội bộ.'],
    ['Có thể thay Ngày / Tháng / Năm sinh bằng một cột Ngày sinh dạng dd/mm/yyyy.'],
    ['Chỉ đọc trang tính đầu tiên, tối đa 5.000 thành viên và 5 MB mỗi tệp.'],
    ['Dòng trùng họ tên, đơn vị, ngày và tháng sinh được bỏ qua; dữ liệu cũ được giữ nguyên.'],
]);
$guide->getColumnDimension('A')->setWidth(110);
$book->setActiveSheetIndex(0);
(new Xlsx($book))->save(dirname(__DIR__).'/public/mau-thanh-vien.xlsx');
$book->disconnectWorksheets();
echo "Created public/mau-thanh-vien.xlsx\n";
