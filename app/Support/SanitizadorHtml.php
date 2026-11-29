<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitiza contenido HTML proveniente del editor enriquecido mediante lista blanca
 * de etiquetas, atributos y paleta institucional para prevenir XSS e inyección CSS.
 */
class SanitizadorHtml
{
    private const ETIQUETAS_PERMITIDAS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'span',
        'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a',
    ];

    private const ETIQUETAS_CON_COLOR = [
        'span', 'strong', 'b', 'em', 'i', 'u', 'a', 'p', 'h2', 'h3', 'li',
    ];

    private const ETIQUETAS_BLOQUEADAS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'form', 'input', 'button', 'svg', 'math',
    ];

    private const COLORES_TEXTO_PERMITIDOS = [
        '#1b365d', '#b34d3e', '#2e6b4e', '#8a5a00', '#5a6b7c',
    ];

    private const COLORES_FONDO_PERMITIDOS = [
        '#fef3c7', '#fde8e4', '#e6f4ea', '#e8eef5',
    ];

    /**
     * Limpia un fragmento HTML conservando únicamente formato editorial seguro.
     */
    public static function limpiar(?string $html): string
    {
        $entrada = trim((string) $html);
        if ($entrada === '') {
            return '';
        }

        // Convierte texto plano heredado en párrafos HTML antes de sanitizar
        if ($entrada === strip_tags($entrada)) {
            return self::convertirTextoPlanoAHtml($entrada);
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $estadoPrevio = libxml_use_internal_errors(true);

        $documento = '<?xml encoding="UTF-8"><html><head>'
            . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . '</head><body>' . $entrada . '</body></html>';

        $dom->loadHTML($documento);
        libxml_clear_errors();
        libxml_use_internal_errors($estadoPrevio);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            return '';
        }

        self::sanitizarHijos($body);

        $salida = '';
        foreach ($body->childNodes as $hijo) {
            $salida .= $dom->saveHTML($hijo);
        }

        return trim($salida);
    }

    /**
     * Renderiza el contenido para vista pública aplicando sanitización defensiva.
     */
    public static function renderizar(?string $contenido): string
    {
        return self::limpiar($contenido);
    }

    /**
     * Verifica si el HTML carece de texto visible (ej. bloques vacíos <p><br></p>).
     */
    public static function estaVacio(?string $html): bool
    {
        $texto = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = str_replace("\u{00A0}", ' ', $texto);

        return trim($texto) === '';
    }

    /**
     * Transforma saltos de línea de registros antiguos en párrafos HTML escapados.
     */
    private static function convertirTextoPlanoAHtml(string $texto): string
    {
        $normalizado = str_replace(["\r\n", "\r"], "\n", $texto);
        $parrafos = preg_split("/\n{2,}/", $normalizado) ?: [];

        $bloques = [];
        foreach ($parrafos as $parrafo) {
            $limpio = trim($parrafo);
            if ($limpio === '') {
                continue;
            }
            $escapado = htmlspecialchars($limpio, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $bloques[] = '<p>' . str_replace("\n", '<br>', $escapado) . '</p>';
        }

        return implode('', $bloques);
    }

    /**
     * Recorre recursivamente el árbol DOM removiendo nodos peligrosos y atributos no autorizados.
     */
    private static function sanitizarHijos(DOMNode $padre): void
    {
        // Copia previa para evitar desfasar la iteración al mutar el árbol DOM
        $hijos = [];
        foreach ($padre->childNodes as $nodo) {
            $hijos[] = $nodo;
        }

        foreach ($hijos as $hijo) {
            if ($hijo->nodeType === XML_COMMENT_NODE) {
                $padre->removeChild($hijo);
                continue;
            }

            if (!$hijo instanceof DOMElement) {
                continue;
            }

            $etiqueta = strtolower($hijo->tagName);

            if (in_array($etiqueta, self::ETIQUETAS_BLOQUEADAS, true)) {
                $padre->removeChild($hijo);
                continue;
            }

            self::sanitizarHijos($hijo);

            if (!in_array($etiqueta, self::ETIQUETAS_PERMITIDAS, true)) {
                self::desenvolverElemento($padre, $hijo);
                continue;
            }

            self::limpiarAtributos($padre, $hijo, $etiqueta);
        }
    }

    /**
     * Elimina todos los atributos salvo href seguro en enlaces y colores autorizados de paleta.
     */
    private static function limpiarAtributos(DOMNode $padre, DOMElement $elemento, string $etiqueta): void
    {
        $hrefSeguro = null;
        $estiloSeguro = null;

        if ($etiqueta === 'a' && $elemento->hasAttribute('href')) {
            $hrefSeguro = self::validarUrlSegura($elemento->getAttribute('href'));
        }

        if (in_array($etiqueta, self::ETIQUETAS_CON_COLOR, true) && $elemento->hasAttribute('style')) {
            $estiloSeguro = self::extraerEstilosSeguros($elemento->getAttribute('style'));
        }

        while ($elemento->attributes->length > 0) {
            $elemento->removeAttributeNode($elemento->attributes->item(0));
        }

        if ($etiqueta === 'a') {
            if ($hrefSeguro === null) {
                self::desenvolverElemento($padre, $elemento);
                return;
            }

            $elemento->setAttribute('href', $hrefSeguro);

            if (str_starts_with($hrefSeguro, 'http://') || str_starts_with($hrefSeguro, 'https://')) {
                $elemento->setAttribute('target', '_blank');
                $elemento->setAttribute('rel', 'noopener noreferrer');
            }
        }

        if ($estiloSeguro !== null) {
            $elemento->setAttribute('style', $estiloSeguro);
        } elseif ($etiqueta === 'span') {
            // Desenvuelve spans sin estilo válido para no acumular nodos vacíos
            self::desenvolverElemento($padre, $elemento);
        }
    }

    /**
     * Reconstruye únicamente propiedades color y background-color si pertenecen a la paleta permitida.
     */
    private static function extraerEstilosSeguros(string $styleAttr): ?string
    {
        $declaraciones = [];

        foreach (explode(';', $styleAttr) as $regla) {
            $partes = explode(':', $regla, 2);
            if (count($partes) !== 2) {
                continue;
            }

            $propiedad = strtolower(trim($partes[0]));
            $hex = self::normalizarColorHex($partes[1]);
            if ($hex === null) {
                continue;
            }

            if ($propiedad === 'color' && in_array($hex, self::COLORES_TEXTO_PERMITIDOS, true)) {
                $declaraciones['color'] = "color: {$hex}";
            } elseif ($propiedad === 'background-color' && in_array($hex, self::COLORES_FONDO_PERMITIDOS, true)) {
                $declaraciones['background-color'] = "background-color: {$hex}";
            }
        }

        return empty($declaraciones) ? null : implode('; ', $declaraciones);
    }

    /**
     * Normaliza valores #rrggbb o rgb(r, g, b) emitidos por el navegador a hexadecimal en minúsculas.
     */
    private static function normalizarColorHex(string $valor): ?string
    {
        $limpio = strtolower(trim($valor));

        if (preg_match('/^#[0-9a-f]{6}$/', $limpio) === 1) {
            return $limpio;
        }

        if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', $limpio, $m) === 1) {
            $r = (int) $m[1];
            $g = (int) $m[2];
            $b = (int) $m[3];
            if ($r <= 255 && $g <= 255 && $b <= 255) {
                return sprintf('#%02x%02x%02x', $r, $g, $b);
            }
        }

        return null;
    }

    /**
     * Reemplaza un elemento no permitido por sus hijos ya sanitizados.
     */
    private static function desenvolverElemento(DOMNode $padre, DOMElement $elemento): void
    {
        while ($elemento->firstChild) {
            $padre->insertBefore($elemento->firstChild, $elemento);
        }
        $padre->removeChild($elemento);
    }

    /**
     * Permite únicamente esquemas http, https y mailto para neutralizar enlaces javascript: o data:.
     */
    private static function validarUrlSegura(string $url): ?string
    {
        $limpia = trim($url);
        if ($limpia === '') {
            return null;
        }

        $partes = parse_url($limpia);
        if ($partes === false || empty($partes['scheme'])) {
            return null;
        }

        $esquema = strtolower($partes['scheme']);
        if (!in_array($esquema, ['http', 'https', 'mailto'], true)) {
            return null;
        }

        return $limpia;
    }
}