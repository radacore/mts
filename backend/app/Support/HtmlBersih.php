<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Bersihkan HTML kiriman user (mis. jawaban essay dari q-editor) sebelum
 * disimpan/ditampilkan dengan v-html. Hanya tag format teks yang diizinkan;
 * script, event handler (onerror, onclick, ...) dan URL javascript: dibuang.
 */
class HtmlBersih
{
    private static ?HTMLPurifier $purifier = null;

    public static function bersihkan(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        if (self::$purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('HTML.Allowed', 'p,br,div,span,b,strong,i,em,u,s,strike,sub,sup,'
                . 'ul,ol,li,blockquote,pre,code,h1,h2,h3,h4,h5,h6,hr,a[href|target],font[color|size]');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            self::$purifier = new HTMLPurifier($config);
        }

        return self::$purifier->purify($html);
    }
}
