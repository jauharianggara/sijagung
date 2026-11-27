<?php

namespace backend\helpers;

use common\components\FormulaSafeValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Sanitasi nilai sebelum ditulis ke berkas ekspor (CSV/XLSX).
 * SPBE D.3 / WSTG T20: nilai teks dari pengguna yang berawalan "= + - @" tidak boleh
 * terbaca Excel sebagai rumus, dan nomor telepon "+62..." harus tetap teks.
 */
final class ExportSanitizer
{
    /** Amankan satu sel untuk CSV. Angka (termasuk negatif dan format ribuan) tidak diubah. */
    public static function cell($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        $probe = ltrim($value, "\t\r\n");   // Excel mengabaikan tab/CR/LF di depan sebelum membaca rumus
        if ($probe === '') {
            return $value;
        }
        $c = $probe[0];
        if ($c === '=' || $c === '@' || $c === '+') {
            return "'" . $value;            // tanda kutip = penanda "teks" di Excel
        }
        if ($c === '-' && !self::isAngka($probe)) {
            return "'" . $value;
        }

        return $value;
    }

    /** Pengganti fputcsv(): 5 argumen pertamanya sama dengan fputcsv bawaan PHP. */
    public static function fputcsv($stream, array $fields, $separator = ',', $enclosure = '"', $escape = '\\')
    {
        return \fputcsv($stream, array_map([self::class, 'cell'], $fields), $separator, $enclosure, $escape);
    }

    /** Pengganti "new Spreadsheet()" untuk EKSPOR: memasang binder aman-rumus (dipakai plan modul). */
    public static function newSpreadsheet()
    {
        Cell::setValueBinder(new FormulaSafeValueBinder());

        return new Spreadsheet();
    }

    /**
     * SPBE G.3/G.6/G.7 — Catat audit unduhan XLSX (tanpa nilai sensitif) dan bersihkan
     * objek PhpSpreadsheet dari memori secara eksplisit sebelum proses diakhiri.
     *
     * @param Spreadsheet|null $spreadsheet
     * @param object|null      $writer
     */
    public static function finishSpreadsheet(&$spreadsheet, &$writer = null)
    {
        $title = '';
        $sheets = 0;
        if ($spreadsheet instanceof Spreadsheet) {
            try {
                $title = (string) $spreadsheet->getProperties()->getTitle();
                $sheets = (int) $spreadsheet->getSheetCount();
            } catch (\Throwable $e) {
                // abaikan kegagalan baca metadata
            }
            $spreadsheet->disconnectWorksheets();
        }

        if (class_exists('\common\components\AuditLogger')) {
            \common\components\AuditLogger::record('export.xlsx', [
                'title' => $title,
                'sheets' => $sheets,
            ], 'info');
            try {
                if (class_exists('\Yii') && \Yii::$app && \Yii::$app->has('log', true)) {
                    \Yii::$app->log->getLogger()->flush(true);
                }
            } catch (\Throwable $e) {
                // abaikan kegagalan flush sebelum exit
            }
        }

        $writer = null;
        $spreadsheet = null;
        unset($writer, $spreadsheet);
        gc_collect_cycles();
        if (function_exists('flush')) {
            @flush();
        }
    }

    private static function isAngka($v)
    {
        $ribuan = '\d{1,3}(?:[.,]\d{3})+';   // 1.234 / 1,234 (boleh berulang)

        return is_numeric($v)                                                     // -123.45 · -0.5 · -1.5e3
            || (bool) preg_match('/^-?\d+(?:[.,]\d+)?%?$/', $v)                    // -123 · -1,23 · -0,5 · -1,5% · -12%
            || (bool) preg_match('/^-?' . $ribuan . '(?:[.,]\d+)?%?$/', $v);       // -1.234.567,89 · -1,234,567.89 · -1.234,56%
    }
}
