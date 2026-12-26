<?php

namespace App\Http\Controllers;

use App\Models\Land;
use App\Models\LabourExpense;
use App\Models\FertilizerRecord;
use App\Models\OtherExpense;
use App\Models\CropStock;
use App\Models\Sale;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Allowed export types, mapped to their model class and CSV column headers.
     */
    private array $exportMap = [
        'lands' => [
            'model' => Land::class,
            'headers' => ['Name', 'Plantation Year'],
            'row' => ['name', 'plantation_year'],
        ],
        'labour' => [
            'model' => LabourExpense::class,
            'headers' => ['Date', 'Type', 'Total Amount', 'Notes'],
            'row' => ['date', 'type', 'total_amount', 'notes'],
        ],
        'fertilizers' => [
            'model' => FertilizerRecord::class,
            'headers' => ['Date Applied', 'Brand', 'Chemical Content', 'Vendor', 'Cost', 'Climate', 'Observation'],
            'row' => ['date_applied', 'brand_name', 'chemical_content', 'vendor_name', 'cost', 'climate', 'observation'],
        ],
        'expenses' => [
            'model' => OtherExpense::class,
            'headers' => ['Date', 'Type', 'Amount', 'Notes'],
            'row' => ['date', 'type', 'amount', 'notes'],
        ],
        'stocks' => [
            'model' => CropStock::class,
            'headers' => ['Date', 'Crop Type', 'Green Kg', 'Processed Kg'],
            'row' => ['date', 'crop_type', 'green_kg', 'processed_kg'],
        ],
        'sales' => [
            'model' => Sale::class,
            'headers' => ['Date', 'Crop Type', 'Buyer', 'Price per Kg', 'Weight Kg', 'Total Income'],
            'row' => ['date', 'crop_type', 'buyer_name', 'price_per_kg', 'weight_kg', 'total_income'],
        ],
    ];

    /**
     * Export a given data type as a CSV download.
     */
    public function export(string $type): StreamedResponse
    {
        abort_unless(array_key_exists($type, $this->exportMap), 404);

        $config = $this->exportMap[$type];
        $modelClass = $config['model'];

        $records = $modelClass::where('user_id', auth()->id())->get();

        $filename = $type . '_export_' . date('Y-m-d') . '.csv';

        $callback = function () use ($records, $config) {
            $handle = fopen('php://output', 'w');

            // Write headers
            fputcsv($handle, $config['headers']);

            // Write each row
            foreach ($records as $record) {
                $row = [];
                foreach ($config['row'] as $field) {
                    $row[] = $record->{$field};
                }
                fputcsv($handle, $row);
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}