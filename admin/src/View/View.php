<?php

namespace Cube\View;

/* Seite des Backends aus einer Vorlage in admin/tpl erzeugen */

final class View
{
    // $shared steht jeder Vorlage zur Verfügung, auch Kopf und Navigation (z.B. lang, permission, param)
    public function __construct(
        private readonly array $shared
    ) {}

    // Ganze Seite mit Kopf und Navigation. Die Vorlage sieht nur diese Daten, als Variablen mit dem Namen des Schlüssels.
    public function page(
        string $template,
        array $data
    ): string
    {
        foreach( ['cbNavMain', 'cbNavSub', 'cbToptabs', 'cbButtons'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        return $this->render(['htmlStart.php', 'header.php', $template, 'htmlEnd.php'], $data);
    }

    // Eigene Seite ohne Kopf und Navigation, die eine andere in einem Rahmen (Lightbox) öffnet
    public function dialog(
        string $template,
        array $data
    ): string
    {
        foreach( ['cbToptabs', 'cbButtons'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        return $this->render(['htmlStart.php', $template, 'htmlEnd.php'], $data);
    }

    // Nur die Vorlage selbst, z.B. für einen Teil einer Seite, den JavaScript nachlädt
    public function part(
        string $template,
        array $data
    ): string
    {
        return $this->render([$template], $data);
    }

    private function render(
        array $templates,
        array $data
    ): string
    {
        $include = static function(): void
        {
            extract(func_get_arg(1), EXTR_SKIP);

            foreach( func_get_arg(0) as $__template ) {
                include C_BACKEND_PATH .'tpl/'. $__template;
            }
        };

        ob_start();

        try {
            $include($templates, $data + $this->shared);

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
