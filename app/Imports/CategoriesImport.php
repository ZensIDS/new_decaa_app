<?php

namespace App\Imports;

use App\Models\Category;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class CategoriesImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    public function model(array $row)
    {
        $values = [];
        $pph = $this->parsePph($row['pph'] ?? null, $row['nama']);

        // Kolom kosong atau file lama tanpa kolom pph: nilai tersimpan tidak ditimpa.
        if ($pph !== null) {
            $values['pph_type'] = $pph;
        }

        return Category::updateOrCreate(['name' => $row['nama']], $values);
    }

    private function parsePph($value, $name): ?string
    {
        $text = strtolower(preg_replace('/\s+/', '', (string) $value));

        if ($text === '') {
            return null;
        }

        return match ($text) {
            '22', 'pph22' => Category::PPH_22,
            '23', 'pph23' => Category::PPH_23,
            '-', '0', 'none', 'tidakada' => Category::PPH_NONE,
            default => throw ValidationException::withMessages([
                'file' => "Jenis PPh \"{$value}\" pada kategori \"{$name}\" tidak dikenal. Isi 22, 23, atau tidak ada.",
            ]),
        };
    }
}