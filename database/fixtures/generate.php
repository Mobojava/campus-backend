<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

$output = __DIR__;

$writer = new XlsxWriter;
$writer->openToFile($output.'/students_messy.xlsx');
$writer->getCurrentSheet()->setName('راهنما');
$writer->addRow(Row::fromValues(['این فایل نمونه است و همهٔ داده‌های آن ساختگی است.']));
$writer->addRow(Row::fromValues(['شیت «دانشجویان» را برای ایمپورت انتخاب کنید.']));

$writer->addNewSheetAndMakeItCurrent()->setName('دانشجویان');
$writer->addRow(Row::fromValues(['لیست دانشجویان نمونه — داده‌ها ساختگی است']));
$writer->addRow(Row::fromValues(['ردیف سوم سرتیترها است']));
$writer->addRow(Row::fromValues([
    'نام و نام خانوادگی',
    'شماره دانشجویی',
    'کد ملی',
    'جنسیت',
    'موبایل',
    'نوع دوره',
]));
$writer->addRow(Row::fromValues([
    'علی يكري',
    '۴۰۱۲۳۴۵۶',
    '۱۲۳۴۵۶۷۸۹۱',
    'آقا',
    '+98 912 345 6789',
    'روزانه',
]));
$writer->addRow(Row::fromValues([
    'سارا كاظمي',
    40123457.0,
    '123456789',
    'خانم',
    '0098 912 123 4567',
    'شبانه',
]));
$writer->addRow(Row::fromValues([
    'رضا تکراری',
    '40123456',
    '4000000004',
    'مرد',
    '9121234567',
    'روزانه',
]));
$writer->addRow(Row::fromValues([
    'تعارض هویتی',
    '50000001',
    '5000000005',
    'مرد',
    '09120000000',
    'روزانه',
]));
$writer->addRow(Row::fromValues([
    'کد نامعتبر',
    '40123458',
    '1234567890',
    'زن',
    '09120000001',
    'روزانه',
]));
$writer->addRow(Row::fromValues([
    'جنسیت ناشناس',
    '40123459',
    '6000000006',
    'نامشخص',
    '09120000002',
    'روزانه',
]));
$writer->addRow(Row::fromValues([
    'تلفن نامعتبر',
    '40123460',
    '7000000007',
    'زن',
    '123',
    'روزانه',
]));
$writer->addRow(Row::fromValues([
    'نگار امیری',
    '40123461',
    '8000000008',
    'زن',
    '09120000004',
    'روزانه',
]));
$writer->close();

$csv = <<<'CSV'
نام,نام خانوادگی,شماره دانشجویی,کد ملی
محمد,يوسفي,۴۰۱۲۳۴۷۰,6000000006
زهرا,كاظمي,4.0123471E+07,123456789
CSV;
file_put_contents($output.'/students_missing_columns.csv', $csv."\n");

$semicolon = <<<'CSV'
لیست نمونه — داده‌ها ساختگی است
نام;نام خانوادگی;شماره دانشجویی;کد ملی;جنسیت;نوع دوره
نگار;امیری;40123480;8000000008;زن;روزانه
CSV;
file_put_contents($output.'/students_semicolon.csv', $semicolon."\n");

echo "Fixtures written to {$output}\n";
