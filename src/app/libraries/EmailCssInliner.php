<?php

/**
 * Aplica el CSS base al HTML de un correo.
 *
 * Admite etiquetas, clases, combinaciones de etiqueta y clases, selectores
 * descendientes y listas separadas por comas. Conserva @media en la cabecera.
 */
class EmailCssInliner{

    /**
     * Aplica al HTML las reglas CSS admitidas como estilos en línea.
     *
     * @param string $html Documento HTML que recibirá los estilos.
     * @param string $css Reglas CSS que se van a aplicar.
     * @return string
     */
    public static function inline(string $html, string $css):string{
        if(trim($html) === '')
            return $html;

        $document = new DOMDocument();

        // Indicamos la codificación a libxml incluso si el HTML es un fragmento.
        // NONET evita que el parser intente acceder a recursos de red.
        $options = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD;
        if(!$document->loadHTML('<?xml encoding="UTF-8"?>'.$html, $options))
            throw new EmailException('No se pudo preparar el HTML del correo.');

        foreach($document->childNodes as $node){
            if($node instanceof DOMProcessingInstruction && $node->target === 'xml'){
                $document->removeChild($node);
                break;
            }
        }

        $document->encoding = 'UTF-8';
        $rules = [];
        $media = [];

        foreach(self::blocks($css) as $order => [$selectors, $declarations]){
            if(preg_match('/\A@media\b/i', $selectors)){
                // Estas reglas dependen del tamaño de pantalla del destinatario.
                $media[] = $selectors.' {'.$declarations.'}';
                continue;
            }

            $declarations = rtrim(trim($declarations), ';');
            if($declarations === '' || str_starts_with($selectors, '@'))
                continue;

            foreach(explode(',', $selectors) as $selector){
                $compiled = self::compileSelector(trim($selector));
                if($compiled !== null){
                    [$query, $classes, $tags] = $compiled;
                    $rules[] = [[$classes, $tags, $order], $query, $declarations.'; '];
                }
            }
        }

        // Las reglas más específicas van después. Si empatan, decide el orden del CSS.
        usort($rules, static fn(array $first, array $second):int => $first[0] <=> $second[0]);

        $xpath = new DOMXPath($document);
        $styles = new SplObjectStorage();
        foreach($rules as [, $query, $declarations])
            foreach($xpath->query($query) as $element)
                $styles[$element] = ($styles[$element] ?? '').$declarations;

        // Añadimos al final el estilo que ya tenía el elemento. Así el orden de
        // las declaraciones y los !important conservan la prioridad CSS.
        foreach($styles as $element)
            $element->setAttribute('style', trim($styles[$element].$element->getAttribute('style')));

        if($media){
            $head = $document->getElementsByTagName('head')->item(0);
            if(!$head){
                $head = $document->createElement('head');
                $document->documentElement->insertBefore($head, $document->documentElement->firstChild);
            }

            $style = $document->createElement('style');
            $style->appendChild($document->createTextNode(implode("\n", $media)));
            $head->appendChild($style);
        }

        $output = $document->saveHTML();
        if($output === false)
            throw new EmailException('No se pudo generar el HTML del correo con los estilos.');

        return $output;
    }


    /**
     * Separa las reglas de nivel superior sin confundir @media con las reglas que contiene.
     *
     * @param string $css Hoja de estilo que se va a analizar.
     * @return array
     */
    private static function blocks(string $css):array{
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        $blocks = [];
        $start = 0;
        $body = 0;
        $depth = 0;
        $quote = null;

        for($position = 0, $length = strlen($css); $position < $length; $position++){
            $char = $css[$position];

            // Una llave dentro de una cadena CSS no abre ni cierra una regla.
            if($quote !== null){
                if($char === '\\')
                    $position++;
                elseif($char === $quote)
                    $quote = null;

                continue;
            }

            if($char === '"' || $char === "'"){
                $quote = $char;
            }elseif($char === '{'){
                if($depth++ === 0)
                    $body = $position + 1;
            }elseif($char === '}' && $depth > 0){
                if(--$depth === 0){
                    $blocks[] = [trim(substr($css, $start, $body - $start - 1)), substr($css, $body, $position - $body)];
                    $start = $position + 1;
                }
            }elseif($char === ';' && $depth === 0){
                // Las directivas sin bloque, como @import, no se incluyen en el correo.
                $start = $position + 1;
            }
        }

        return $blocks;
    }


    /**
     * Traduce un selector del subconjunto admitido a XPath y calcula su especificidad.
     *
     * @param string $selector Selector CSS que se va a traducir.
     * @return array|null
     */
    private static function compileSelector(string $selector):?array{
        $steps = [];
        $classes = $tags = 0;

        foreach(preg_split('/\s+/', $selector) as $part){
            if($part === '' || !preg_match('/\A([a-z][a-z0-9-]*|\*)?((?:\.[a-z_-][a-z0-9_-]*)*)\z/i', $part, $match))
                return null;

            $tag = strtolower($match[1]);
            $step = $tag !== '' ? $tag : '*';
            if($step !== '*')
                $tags++;

            // Rodear la lista de clases con espacios evita coincidencias parciales.
            foreach(explode('.', $match[2]) as $class){
                if($class !== ''){
                    $step .= "[contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')]";
                    $classes++;
                }
            }

            $steps[] = $step;
        }

        return ['//'.implode('//', $steps), $classes, $tags];
    }
}
