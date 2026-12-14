<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookHtmlSanitizer
{
    public function sanitize(string $html): string
    {
        File::ensureDirectoryExists(storage_path('framework/cache/htmlpurifier'));
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.DefinitionID', 'rasa-academic-content');
        $config->set('HTML.DefinitionRev', 2);
        $config->set('HTML.Allowed', 'p[style],br,strong,b,em,i,u,s,del,ins,sub,sup,span[style|class],code,pre[class],h2[id|style],h3[id|style],h4[id|style],ul[style],ol[style],li[id|style],blockquote[style],div[class|style],table[style|class|border],thead,tbody,tfoot,tr[style],th[style|colspan|rowspan|scope],td[style|colspan|rowspan],caption,a[href|title|id|target|rel],img[src|alt|width|height|title|style],figure[class|style],figcaption,math[xmlns|display],mrow,mi,mn,mo,msup,msub,mfrac,msqrt,mroot,mtext,mspace,mover,munder,munderover,mtable,mtr,mtd,hr');
        $config->set('CSS.AllowedProperties', [
            'color',
            'background-color',
            'font-family',
            'font-size',
            'font-weight',
            'font-style',
            'text-decoration',
            'text-align',
            'line-height',
            'padding-left',
            'margin-left',
            'list-style-type',
            'width',
            'height',
            'border',
            'border-collapse',
            'vertical-align',
        ]);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.EnableID', true);
        $config->set('Cache.SerializerPath', storage_path('framework/cache/htmlpurifier'));

        $definition = $config->maybeGetRawHTMLDefinition();
        if ($definition) {
            $definition->addElement('figure', 'Block', 'Flow', 'Common');
            $definition->addElement('figcaption', 'Block', 'Inline', 'Common');
            $definition->addElement('math', 'Inline', 'Flow', 'Common', [
                'xmlns' => 'Text',
                'display' => 'Enum#block,inline',
            ]);
            foreach (['mrow', 'mi', 'mn', 'mo', 'msup', 'msub', 'mfrac', 'msqrt', 'mroot', 'mtext', 'mspace', 'mover', 'munder', 'munderover', 'mtable', 'mtr', 'mtd'] as $element) {
                $definition->addElement($element, 'Inline', 'Flow', 'Common');
            }
        }

        $sanitized = (new HTMLPurifier($config))->purify($html);
        $this->validateAccessibleStructure($sanitized);

        return $this->withHeadingIds($sanitized);
    }

    public function withHeadingIds(string $html): string
    {
        return $this->addHeadingIds($html);
    }

    private function validateAccessibleStructure(string $html): void
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
                throw new \RuntimeException('Book content could not be validated as HTML.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new \DOMXPath($document);
        $previousHeadingLevel = 1;
        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') ?: [] as $heading) {
            $level = (int) substr(strtolower($heading->nodeName), 1);
            if ($level < 2 || $level > 4 || $level > $previousHeadingLevel + 1) {
                throw ValidationException::withMessages([
                    'content_html' => 'Use Heading 2, Heading 3, and Heading 4 in order, starting with Heading 2 after the chapter title.',
                ]);
            }
            $previousHeadingLevel = $level;
        }

        foreach ($xpath->query('//img') ?: [] as $image) {
            if (trim($image->attributes?->getNamedItem('alt')?->nodeValue ?? '') === '') {
                throw ValidationException::withMessages([
                    'content_html' => 'Every in-content image must have descriptive alternative text.',
                ]);
            }
        }
    }

    private function addHeadingIds(string $html): string
    {
        if (! preg_match('/<h[2-4]\b/i', $html)) {
            return $html;
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
                throw new \RuntimeException('Book headings could not be assigned section links.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $container = $document->getElementsByTagName('div')->item(0);
        if (! $container) {
            return $html;
        }

        $usedIds = [];
        $xpath = new \DOMXPath($document);
        foreach ($xpath->query('//*[@id]') ?: [] as $element) {
            if (preg_match('/^h[2-4]$/i', $element->nodeName)) {
                continue;
            }
            $id = trim($element->getAttribute('id'));
            if ($id !== '') {
                $usedIds[$id] = true;
            }
        }

        foreach ($xpath->query('//h2|//h3|//h4') ?: [] as $heading) {
            $id = trim($heading->getAttribute('id'));
            if ($id !== '' && ! isset($usedIds[$id])) {
                $usedIds[$id] = true;
                continue;
            }

            $base = 'section-'.(Str::slug($heading->textContent) ?: 'heading');
            $id = $base;
            $suffix = 2;
            while (isset($usedIds[$id])) {
                $id = $base.'-'.$suffix++;
            }
            $heading->setAttribute('id', $id);
            $usedIds[$id] = true;
        }

        $result = '';
        foreach ($container->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }
}
