<?php

namespace Tests\Unit\Services\Posters;

use App\Services\Imports\PdfConverterService;
use App\Services\Posters\PosterTextExtractor;
use Illuminate\Http\UploadedFile;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PosterTextExtractorPdfFallbackTest extends TestCase
{
    #[Test]
    public function it_falls_back_to_local_pdf_parser_when_external_converter_fails(): void
    {
        $converter = Mockery::mock(PdfConverterService::class);
        $converter->shouldReceive('convertFromBinary')->once()->andReturn(null);

        $extractor = new PosterTextExtractor($converter);

        $pdf = $this->minimalTextPdf('Farske oznamy na 4. adventnu nedelu 2026 v kostole sv. Alzbety o 18:00. Srdecne pozyvame vsetkych veriacich na vianocny koncert a svatu omsu v piatok vecer o 18:00.');
        $path = (string) tempnam(sys_get_temp_dir(), 'pdf_fallback_');
        file_put_contents($path, $pdf);

        try {
            $file = new UploadedFile($path, 'oznamy.pdf', 'application/pdf', null, true);
            $extraction = $extractor->fromUploadedFile($file);

            $this->assertSame('pdf', $extraction->kind);
            $this->assertTrue($extraction->hasUsableText());
            $this->assertStringContainsString('Farske oznamy', $extraction->text);
        } finally {
            @unlink($path);
        }
    }

    /** Minimálny platný PDF 1.4 s textovou vrstvou, ktorý `smalot/pdfparser` spoľahlivo prečíta. */
    private function minimalTextPdf(string $text): string
    {
        $stream = "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
        $len = strlen($stream);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => "<< /Length {$len} >>\nstream\n{$stream}\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
