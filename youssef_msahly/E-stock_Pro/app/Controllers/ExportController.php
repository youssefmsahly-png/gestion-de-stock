<?php

class ExportController extends Controller
{
    public function csv(): void
    {
        $this->requireLogin();

        $filename = 'inventaire_' . date('Y-m-d') . '.csv';
        $manager = new StockManager();
        $manager->exporterStockCSV($filename);
    }
}
