<?php
// Rich text (Quill) HTML tisztítása mentés előtt — engedélyezőlistás (allowlist) alapon.
// Védelem stored XSS ellen: script/iframe/on* attribútumok/javascript: URL-ek eltávolítása.

function sanitizeRichHtml(?string $html): string {
    $html = (string)$html;
    if (trim($html) === '') return '';

    // Elem -> engedélyezett attribútumok (a globális 'class' és 'style' külön kezelve)
    static $allowed = [
        'p'=>[], 'br'=>[], 'hr'=>[], 'div'=>[], 'span'=>[], 'strong'=>[], 'b'=>[], 'em'=>[], 'i'=>[],
        'u'=>[], 's'=>[], 'strike'=>[], 'sub'=>[], 'sup'=>[], 'blockquote'=>[], 'pre'=>[], 'code'=>[],
        'h1'=>[], 'h2'=>[], 'h3'=>[], 'h4'=>[], 'h5'=>[], 'h6'=>[],
        'ul'=>[], 'ol'=>['start'], 'li'=>['data-list'],
        'a'=>['href','title','target','rel'],
        'img'=>['src','alt','title','width','height'],
        'table'=>[], 'thead'=>[], 'tbody'=>[], 'tfoot'=>[], 'tr'=>[],
        'td'=>['colspan','rowspan'], 'th'=>['colspan','rowspan'], 'caption'=>[],
        'figure'=>[], 'figcaption'=>[],
    ];
    // Ezeket a tartalmukkal együtt töröljük
    static $dropWithContent = ['script','style','iframe','object','embed','noscript','template','svg','math','form','link','meta','base','applet','frame','frameset','textarea','select'];

    $safeUrl = function (string $url, bool $isImg) {
        $url = trim(preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($url === '') return false;
        if (preg_match('#^([a-z][a-z0-9+.\-]*):#i', $url, $m)) {
            $scheme = strtolower($m[1]);
            if (in_array($scheme, ['http', 'https'], true)) return true;
            if (!$isImg && in_array($scheme, ['mailto', 'tel'], true)) return true;
            if ($isImg && $scheme === 'data' && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $url)) return true;
            return false;
        }
        return true; // relatív URL
    };
    $safeStyle = function (string $style) {
        $s = strtolower(html_entity_decode($style, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/url\s*\(|expression|javascript|@import|behavior|binding|\\\\|\/\*|<|>/', $s)) return false;
        return (bool)preg_match('/^[\w\s:;#%.,()\-"\'!]*$/', $s);
    };

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__root');
    if (!$root) return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');

    $clean = function (DOMNode $parent) use (&$clean, $allowed, $dropWithContent, $safeUrl, $safeStyle) {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMComment || $node instanceof DOMProcessingInstruction || $node instanceof DOMCdataSection) {
                $parent->removeChild($node);
                continue;
            }
            if (!($node instanceof DOMElement)) continue;
            $tag = strtolower($node->tagName);

            if (in_array($tag, $dropWithContent, true)) { $parent->removeChild($node); continue; }

            $clean($node); // gyerekek először

            if (!array_key_exists($tag, $allowed)) { // ismeretlen tag: kicsomagoljuk, a tartalom marad
                while ($node->firstChild) $parent->insertBefore($node->firstChild, $node);
                $parent->removeChild($node);
                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->name);
                $val  = $attr->value;
                $keep = false;
                if ($name === 'class') {
                    $keep = (bool)preg_match('/^[\w\- ]*$/', $val);
                } elseif ($name === 'style') {
                    $keep = $safeStyle($val);
                } elseif (in_array($name, $allowed[$tag], true)) {
                    if ($name === 'href')     $keep = $safeUrl($val, false);
                    elseif ($name === 'src')  $keep = $safeUrl($val, true);
                    elseif ($name === 'target') $keep = in_array($val, ['_blank', '_self'], true);
                    elseif ($name === 'data-list') $keep = in_array($val, ['bullet', 'ordered', 'checked', 'unchecked'], true);
                    else                      $keep = true;
                }
                if (!$keep) $node->removeAttribute($attr->name);
            }
            if ($tag === 'a' && $node->getAttribute('target') === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
    };
    $clean($root);

    $out = '';
    foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
    return $out;
}
