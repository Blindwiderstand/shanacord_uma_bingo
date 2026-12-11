<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

final class View
{
    /** @var array<string, mixed> Data available to every template (current player, admin flag, ...). */
    private array $shared = [];

    public function __construct(private readonly string $templateDir)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** Render a template inside the page layout. */
    public function page(string $template, array $data = [], int $status = 200): Response
    {
        $data += $this->shared;
        $data['content'] = $this->render($template, $data);
        $data['flashes'] = Session::takeFlashes();

        return Response::html($this->render('layout', $data), $status);
    }

    /** Render a single template (or partial) to a string. */
    public function render(string $template, array $data = []): string
    {
        $file = $this->templateDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template not found: {$template}");
        }
        $data += $this->shared;
        $data['view'] = $this;

        ob_start();
        try {
            (static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, $data);
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }

        return (string) ob_get_clean();
    }
}
