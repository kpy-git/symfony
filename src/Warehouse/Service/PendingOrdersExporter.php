<?php

namespace App\Warehouse\Service;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

class PendingOrdersExporter
{
    private string $path;

    public function __construct(
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        string $projectDir
    )
    {
        $this->path = Path::join($projectDir, 'var', 'files');
    }

    public function exportToXls(array $orders): string
    {
        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pedidos pendientes');

        $sheet->fromArray([
            ['Pedido', 'SKU', 'Producto', 'Formato', 'Unidades']
        ]);

        foreach (range('A', 'E') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $row = 2;
        foreach ($orders as $order) {
            $sheet->fromArray([
                [
                    $order['id_order'],
                    "{$order['id_product']}-{$order['id_product_attribute']}",
                    $order['name'],
                    $order['formato'],
                    $order['quantity']
                ]
            ], null, "A" . $row++);
        }

        $tempFile = $this->filesystem->tempnam($this->path, 'orders_pending_' . time());

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        $spreadsheet->disconnectWorksheets();

        return $tempFile;
    }
}
