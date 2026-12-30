<?php

namespace App\Exports;

use App\Models\Category;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CategoriesExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private bool $templateOnly = false) {}

    public function collection()
    {
        if ($this->templateOnly) { return collect([]); }
        $query = Category::query();
        // if ($this->type) { $query->where('type', $this->type); }

        return $query->get();
    }

    public function headings(): array
    {
        return ['nama', 'pph'];
    }

    public function map($row): array
    {
        $pph = [Category::PPH_22 => '22', Category::PPH_23 => '23'][$row->pph_type] ?? 'tidak ada';

        return [$row->name, $pph];
    }
}