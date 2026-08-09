<?php
declare(strict_types=1);

namespace App\Service;

final class ExcelExport
{
    /**
     * 以 Excel XML Spreadsheet 2003 格式下载 .xls 文件。
     * @param string $filename 下载文件名（建议以 .xls 结尾）
     * @param string $sheetName 工作表名称
     * @param string[] $headers 表头
     * @param array<int, array> $rows 行数据
     */
    public static function download(string $filename, string $sheetName, array $headers, array $rows): void
    {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" ';
        echo 'xmlns:o="urn:schemas-microsoft-com:office:office" ';
        echo 'xmlns:x="urn:schemas-microsoft-com:office:excel" ';
        echo 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
        echo '<Worksheet ss:Name="' . self::e($sheetName) . '">';
        echo '<Table>';

        echo '<Row>';
        foreach ($headers as $header) {
            echo '<Cell><Data ss:Type="String">' . self::e((string) $header) . '</Data></Cell>';
        }
        echo '</Row>';

        foreach ($rows as $row) {
            echo '<Row>';
            foreach ($row as $cell) {
                $value = (string) $cell;
                $type = is_numeric($cell) && !str_contains($value, ' ') ? 'Number' : 'String';
                echo '<Cell><Data ss:Type="' . $type . '">' . self::e($value) . '</Data></Cell>';
            }
            echo '</Row>';
        }

        echo '</Table>';
        echo '</Worksheet>';
        echo '</Workbook>';
        exit;
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }
}
