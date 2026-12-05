<?php

namespace DynamikaSolucoesWeb\SuporteTecnico;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** HTML que sai da API e é exibido sem escape no navegador (mensagens, avisos, descrições). */
final class Html
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function limpar(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        self::$sanitizer ??= new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowMediaSchemes(['https', 'http', 'data'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank'));

        return self::$sanitizer->sanitize($html);
    }

    private static ?HtmlSanitizer $doEditor = null;

    /** HTML vindo do editor de texto: só formatação, links e tabelas; imagens, vídeos e frames saem. */
    public static function deEditor(?string $html): string
    {
        self::$doEditor ??= new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->dropElement('img')->dropElement('picture')->dropElement('video')->dropElement('audio')->dropElement('iframe')->dropElement('svg')
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank'));

        $limpo = self::$doEditor->sanitize((string) $html);

        return self::vazio($limpo) ? '' : $limpo;
    }

    /** Editor "vazio" costuma mandar <p><br></p>: conta só o texto. */
    public static function vazio(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html)), " \t\n\r\0\x0B\u{A0}") === '';
    }

    /** Texto digitado num campo simples vira parágrafos, com o conteúdo escapado. */
    public static function deTexto(string $texto): string
    {
        $paragrafos = preg_split('/\R{2,}/', trim($texto)) ?: [];

        return implode('', array_map(fn (string $p) => '<p>' . nl2br(e(trim($p)), false) . '</p>', $paragrafos));
    }
}
