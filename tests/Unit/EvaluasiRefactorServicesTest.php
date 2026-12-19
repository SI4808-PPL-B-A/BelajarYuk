<?php

namespace Tests\Unit;

use App\Support\CsvExporter;
use Tests\TestCase;

class EvaluasiRefactorServicesTest extends TestCase
{
    public function test_csv_exporter_menghasilkan_header_dan_baris_valid(): void
    {
        $response = CsvExporter::toResponse(
            ['ID', 'Judul', 'Status'],
            [
                [1, 'Tugas Aljabar', 'aktif'],
                [2, 'Kuis Harian', 'selesai'],
            ],
            'uji-rekap.csv'
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('uji-rekap.csv', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('ID,Judul,Status', $response->getContent());
        $this->assertStringContainsString('1,"Tugas Aljabar",aktif', $response->getContent());
    }
}
