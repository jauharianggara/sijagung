<?php

namespace common\components;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\IValueBinder;

/**
 * Value binder ekspor XLSX: string berawalan "=" dan "+" SELALU teks (bukan rumus / angka).
 * Rumus yang memang disengaja ditulis dengan setCellValueExplicit(..., DataType::TYPE_FORMULA).
 */
final class FormulaSafeValueBinder implements IValueBinder
{
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $probe = ltrim($value, " \t\r\n");
            if ($probe !== '' && ($probe[0] === '=' || $probe[0] === '+')) {
                $cell->setValueExplicit($value, DataType::TYPE_STRING);

                return true;
            }
        }

        return (new DefaultValueBinder())->bindValue($cell, $value);
    }
}
