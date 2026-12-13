<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    private string $basePath;
    private array $data = [];
    private ?string $layout = null;

    public function __construct(string $basePath = APP_ROOT . '/app/templates')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function assign(string $key, mixed $value): self
    {
        $this->data[$key] = $value;
        return $this;
    }

    public function with(array $data): self
    {
        $this->data = array_merge($this->data, $data);
        return $this;
    }

    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $this->data = array_merge($this->data, $data);
        $this->layout = $layout;

        $content = $this->partial($template, $this->data);

        if ($this->layout !== null) {
            $data = array_merge($this->data, ['content' => $content]);
            // 布局名含 "/" 时视为相对 templates 根的路径（如 admin/layout），
            // 否则沿用旧的 layout/ 前缀（如 layout => layout/layout）。
            $layoutFile = strpos($this->layout, '/') !== false
                ? $this->layout
                : 'layout/' . $this->layout;
            return $this->partial($layoutFile, $data);
        }

        return $content;
    }

    public function partial(string $template, array $data = []): string
    {
        $file = $this->basePath . '/' . $template . '.php';
        if (!file_exists($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        return ob_get_clean();
    }

    public function e(string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
