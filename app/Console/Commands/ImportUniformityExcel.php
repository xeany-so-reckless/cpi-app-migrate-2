<?php

namespace App\Console\Commands;

use App\Models\UniformityRit;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * SEKALI PAKAI: impor data Uniformity dari Excel hasil download web lama
 * (sheet "Data_Rit" + "Data_Uniformity"). Hapus file ini setelah selesai.
 *
 * Contoh:
 *   php artisan uniformity:import storage/app/uniformity.xlsx --dry-run
 *   php artisan uniformity:import storage/app/uniformity.xlsx
 */
class ImportUniformityExcel extends Command
{
    protected $signature = 'uniformity:import {file : Path file .xlsx} {--dry-run : Cek saja, tidak menyimpan}';

    protected $description = 'Impor data Uniformity dari Excel (sekali pakai)';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');

        $book = IOFactory::load($path);
        $sheetRit = $book->getSheetByName('Data_Rit');
        $sheetSample = $book->getSheetByName('Data_Uniformity');
        if (! $sheetRit || ! $sheetSample) {
            $this->error("Sheet 'Data_Rit' dan 'Data_Uniformity' wajib ada.");
            return self::FAILURE;
        }

        // Baris data = baris ke-2 dst, yang kolom No Rit-nya terisi.
        $rowsRit = array_values(array_filter(
            array_slice($sheetRit->toArray(null, true, false, false), 1),
            fn ($r) => isset($r[1]) && trim((string) $r[1]) !== ''
        ));
        $rowsSample = array_values(array_filter(
            array_slice($sheetSample->toArray(null, true, false, false), 1),
            fn ($r) => isset($r[0]) && trim((string) $r[0]) !== ''
        ));

        if (count($rowsRit) !== count($rowsSample)) {
            $this->error('Jumlah baris tidak sama: Data_Rit=' . count($rowsRit) . ', Data_Uniformity=' . count($rowsSample) . '. Dibatalkan.');
            return self::FAILURE;
        }

        // Validasi & gabungkan dulu SEMUA baris sebelum menyimpan apa pun.
        $items = [];
        $errors = [];
        foreach ($rowsRit as $i => $r) {
            $baris = $i + 2;
            $noRit = $this->normalisasiRit($r[1]);
            $noRitSample = $this->normalisasiRit($rowsSample[$i][0]);

            if ($noRit !== $noRitSample) {
                $errors[] = "Baris {$baris}: No Rit tidak cocok antar sheet ({$noRit} vs {$noRitSample}).";
                continue;
            }

            try {
                $tanggal = $this->parseTanggal($r[0]);
            } catch (\Throwable $e) {
                $errors[] = "Baris {$baris} ({$noRit}): tanggal tidak valid.";
                continue;
            }

            $samples = [];
            foreach (array_slice($rowsSample[$i], 1) as $v) {
                if ($v !== null && $v !== '' && is_numeric($v) && (float) $v > 0) {
                    $samples[] = (float) $v;
                }
            }

            $kandang = strtoupper(trim((string) $r[2]));
            if ($kandang === '' || ! is_numeric($r[3]) || ! is_numeric($r[4]) || ! is_numeric($r[5]) || ! is_numeric($r[6])) {
                $errors[] = "Baris {$baris} ({$noRit}): Asal Kandang / Size / Kg DTA / Ekor DTA tidak lengkap.";
                continue;
            }
            if (count($samples) === 0) {
                $errors[] = "Baris {$baris} ({$noRit}): tidak ada data sample.";
                continue;
            }
            if (count($samples) > 200) {
                $samples = array_slice($samples, 0, 200);
            }

            $items[] = [
                'tanggal'      => $tanggal,
                'no_rit'       => $noRit,
                'asal_kandang' => $kandang,
                'size_min'     => (float) $r[3],
                'size_max'     => (float) $r[4],
                'kg_dta'       => (float) $r[5],
                'ekor_dta'     => (int) round((float) $r[6]),
                'samples'      => $samples,
            ];
        }

        if ($errors) {
            foreach ($errors as $e) {
                $this->error($e);
            }
            $this->error('Ada error di file. Tidak ada data yang disimpan.');
            return self::FAILURE;
        }

        $this->table(
            ['Tanggal', 'No Rit', 'Asal Kandang', 'Min', 'Max', 'Kg DTA', 'Ekor', 'Sample'],
            array_map(fn ($x) => [$x['tanggal'], $x['no_rit'], $x['asal_kandang'], $x['size_min'], $x['size_max'], $x['kg_dta'], $x['ekor_dta'], count($x['samples'])], $items)
        );

        if ($dry) {
            $this->info(count($items) . ' rit valid. Mode --dry-run: tidak ada yang disimpan.');
            return self::SUCCESS;
        }

        $berhasil = 0;
        $dilewati = 0;
        foreach ($items as $x) {
            if (UniformityRit::where('tanggal', $x['tanggal'])->where('no_rit', $x['no_rit'])->exists()) {
                $this->warn("Dilewati (sudah ada): {$x['no_rit']} tanggal {$x['tanggal']}");
                $dilewati++;
                continue;
            }

            DB::transaction(function () use ($x) {
                $rit = UniformityRit::create([
                    'tanggal'      => $x['tanggal'],
                    'no_rit'       => $x['no_rit'],
                    'asal_kandang' => $x['asal_kandang'],
                    'size_min'     => $x['size_min'],
                    'size_max'     => $x['size_max'],
                    'kg_dta'       => $x['kg_dta'],
                    'ekor_dta'     => $x['ekor_dta'],
                ]);

                foreach ($x['samples'] as $index => $berat) {
                    $rit->samples()->create([
                        'sample_index' => $index + 1,
                        'berat'        => $berat,
                    ]);
                }

                $rit->recalculateFromSamples();
                $rit->save();

                ActivityLogger::log('uniformity', 'create', "Data Rit {$rit->no_rit} (tanggal {$x['tanggal']}) diimpor dari Excel web lama");
            });

            $berhasil++;
        }

        $this->info("Selesai. Tersimpan: {$berhasil}, dilewati (duplikat): {$dilewati}.");
        return self::SUCCESS;
    }

    /** 1 / "Rit-01" / "RIT 1" -> "RIT-01" */
    private function normalisasiRit($v): string
    {
        $s = strtoupper(trim((string) $v));
        if (preg_match('/(\d+)\s*$/', $s, $m)) {
            return 'RIT-' . str_pad((string) ((int) $m[1]), 2, '0', STR_PAD_LEFT);
        }
        return $s;
    }

    private function parseTanggal($v): string
    {
        if (is_numeric($v)) {
            return Date::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        return Carbon::parse((string) $v)->format('Y-m-d');
    }
}
