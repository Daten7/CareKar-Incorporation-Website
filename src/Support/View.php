<?php

declare(strict_types=1);

namespace CareKar\Support;

use RuntimeException;

/**
 * Plain-PHP templates. A template may set $layout (default 'main') and $title/$description;
 * its output is injected into the layout as $content. Always escape output with e().
 */
final class View
{
    /** Variables a template may set to talk to its layout. */
    private const META_KEYS = ['layout', 'title', 'description', 'bodyClass', 'noindex', 'portal'];

    /** @param array<string, mixed> $shared variables available to every template */
    public function __construct(private string $dir, private array $shared = [])
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = []): string
    {
        $vars = array_merge($this->shared, $data);
        $content = $this->capture($template, $vars, $meta);

        $layout = array_key_exists('layout', $meta) ? $meta['layout'] : 'main';
        if (!is_string($layout) || $layout === '') {
            return $content;
        }

        return $this->capture('layouts/' . $layout, array_merge($vars, $meta, ['content' => $content]), $unused);
    }

    /** Render a partial without a layout. @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): string
    {
        return $this->capture($template, array_merge($this->shared, $data), $unused);
    }

    /**
     * @param array<string, mixed> $vars
     * @param array<string, mixed>|null $meta receives layout/title/description set inside the template
     */
    private function capture(string $template, array $vars, ?array &$meta): string
    {
        $file = $this->dir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template not found: {$template}");
        }

        $render = static function (string $__file, array $__vars): array {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $__e) {
                ob_end_clean();
                throw $__e;
            }
            $__out = (string) ob_get_clean();
            $__meta = array_intersect_key(get_defined_vars(), array_flip(self::META_KEYS));

            return [$__out, $__meta];
        };

        [$out, $meta] = $render($file, $vars);

        return $out;
    }
}
