<?php

namespace backend\helpers;

use Yii;
use yii\helpers\Html;
use yii\helpers\HtmlPurifier;

/**
 * Pelindungan XSS & filter output sesuai konteks (HTML, atribut, JS, URI, HTML kaya).
 * SPBE D.5 & D.6: pemfilteran masukan terhadap tag/skrip XSS serta pengkodean keluaran.
 */
final class XssSanitizer
{
    /**
     * Periksa apakah teks polos mengandung tag HTML, event handler, atau protokol skrip berbahaya.
     * Sengaja mengizinkan simbol sah berdiri sendiri seperti "(>20 mgg)", "< 5 kg", dan "&".
     */
    public static function mengandungSkrip($value)
    {
        if (!is_string($value) || trim($value) === '') {
            return false;
        }

        // Normalisasi karakter kontrol tersembunyi (tab/CR/LF/null) untuk cek skema URI
        $tanpaKontrol = preg_replace('/[\x00-\x20]+/', '', $value);

        // 1. Tag HTML pembuka/penutup, komentar HTML, atau instruksi pemrosesan (<?php, <!DOCTYPE)
        if (preg_match('/<\s*\/?\s*[a-zA-Z!\/?][^>]*>/', $value)) {
            return true;
        }

        // 2. Pembukaan tag berbahaya meski tanpa penutup ">" (mis. "<img src=x onerror=alert(1)")
        if (preg_match('/<\s*(script|iframe|object|embed|svg|img|body|html|style|link|meta|form|input|button|details|marquee|video|audio|source|math|base|template|textarea|title)\b/i', $value)) {
            return true;
        }

        // 3. Protokol skrip berbahaya (javascript:, vbscript:, data:text/html)
        if (preg_match('/(?:javascript|vbscript):/i', $tanpaKontrol) || preg_match('/data:text\/html/i', $tanpaKontrol)) {
            return true;
        }

        // 4. Atribut event handler DOM (onerror=, onload=, onclick=, dst.)
        if (preg_match('/\bon(?:load|error|click|dblclick|mouse[a-z]+|key[a-z]+|focus|blur|change|submit|input|reset|toggle|pointer[a-z]+|touch[a-z]+|animation[a-z]+|transition[a-z]+|scroll|wheel|drag[a-z]+|drop|copy|cut|paste|contextmenu|before[a-z]+|after[a-z]+|hashchange|popstate|message|storage|unload|resize|abort|canplay|ended|play|pause|seek[a-z]+|volumechange|start|finish)\s*=/i', $value)) {
            return true;
        }

        return false;
    }

    /** Sanitasi konten HTML kaya (rich-text) memakai HTMLPurifier bawaan Yii2. */
    public static function bersihkanHtml($html)
    {
        if ($html === null || $html === '') {
            return '';
        }

        return HtmlPurifier::process((string) $html);
    }

    /** Encode teks biasa untuk konteks HTML dan atribut HTML (aman terhadap null). */
    public static function teks($value)
    {
        if ($value === null) {
            return '';
        }

        return Html::encode((string) $value);
    }

    /** Encode data PHP ke JSON aman untuk disisipkan langsung di dalam blok <script>. */
    public static function json($data)
    {
        $encoded = json_encode(
            $data,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
        );

        return $encoded === false ? 'null' : $encoded;
    }

    /**
     * Validasi URL kembali (mis. dari Yii::$app->request->referrer): hanya mengizinkan
     * path relatif ("/..." bukan "//...") atau URL dengan host yang sama dengan aplikasi.
     */
    public static function urlKembaliAman($referrer, $fallback = ['index'])
    {
        if (!is_string($referrer)) {
            return $fallback;
        }

        $url = trim($referrer);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return $fallback;
        }

        // Path relatif situs sendiri (tolak protocol-relative "//..." dan "/\...")
        if ($url[0] === '/') {
            if (isset($url[1]) && ($url[1] === '/' || $url[1] === '\\')) {
                return $fallback;
            }
            return $url;
        }

        $parsed = parse_url($url);
        if (!is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return $fallback;
        }

        $scheme = strtolower($parsed['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return $fallback;
        }

        $hostInfo = (Yii::$app && Yii::$app->has('request') && method_exists(Yii::$app->request, 'getHostInfo'))
            ? Yii::$app->request->getHostInfo()
            : '';
        $appParsed = $hostInfo !== '' ? parse_url($hostInfo) : null;
        if (!is_array($appParsed) || empty($appParsed['host'])) {
            return $fallback;
        }

        if (strtolower($parsed['host']) !== strtolower($appParsed['host'])) {
            return $fallback;
        }

        $refPort = isset($parsed['port']) ? (int) $parsed['port'] : null;
        $appPort = isset($appParsed['port']) ? (int) $appParsed['port'] : null;
        if ($refPort !== $appPort) {
            return $fallback;
        }

        return $url;
    }

    /** Bangun elemen <option> dengan nilai dan label ter-encode aman untuk endpoint AJAX list. */
    public static function opsiSelect($value, $label)
    {
        return '<option value="' . self::teks($value) . '">' . self::teks($label) . '</option>';
    }
}
