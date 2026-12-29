<?php

namespace App\Imports;

use App\Models\Product;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/** Excel-based stock availability update: columns sku, availability, available_quantity. */
class AvailabilityImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public array $errors = [];
    public int $updated = 0;

    public function collection(Collection $rows): void
    {
        $valid = [];
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $data = [
                'sku' => trim((string) ($row['sku'] ?? '')),
                'availability' => Str::snake(Str::lower(trim((string) ($row['availability'] ?? '')))),
                'available_quantity' => ($row['available_quantity'] ?? '') === '' ? null : $row['available_quantity'],
            ];
            $v = Validator::make($data, [
                'sku' => ['required', 'string'],
                'availability' => ['required', 'in:'.implode(',', array_keys(Product::AVAILABILITY))],
                'available_quantity' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            ]);
            $errors = $v->errors()->all();
            $product = $data['sku'] !== '' ? Product::where('sku', $data['sku'])->first() : null;
            if ($data['sku'] !== '' && ! $product) {
                $errors[] = "Unknown SKU \"{$data['sku']}\".";
            }
            if ($errors) {
                $this->errors[$line] = $errors;

                continue;
            }
            $valid[] = [$product, $data];
        }

        if ($this->errors) {
            return;
        }

        $stock = app(StockService::class);
        DB::transaction(function () use ($valid, $stock) {
            foreach ($valid as [$product, $data]) {
                $track = $data['available_quantity'] !== null;
                if ($stock->update($product, $data['availability'], $track, $track ? (int) $data['available_quantity'] : null, 'import', 'Excel availability import')) {
                    $this->updated++;
                }
            }
        });
    }
}
