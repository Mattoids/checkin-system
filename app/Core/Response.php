<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url, int $code = 302): void
    {
        header("Location: {$url}", true, $code);
        exit;
    }

    public static function html(string $content, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $content;
        exit;
    }

    public static function error(string $message, int $code = 500): void
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
        echo '<h1>Error</h1><p>' . htmlspecialchars($message) . '</p>';
        exit;
    }
}
