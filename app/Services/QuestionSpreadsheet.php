<?php

namespace App\Services;

use App\Models\Exam;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use ZipArchive;

class QuestionSpreadsheet
{
    private const COLUMNS = ['Jenis', 'Pertanyaan', 'Pilihan', 'Kunci', 'Bobot', 'Pembahasan', 'Referensi', 'Aktif'];

    public function __construct(private QuestionWriter $writer) {}

    public function import(Exam $exam, string $path): int
    {
        $this->checkArchive($path);
        $reader = new Xlsx;
        $reader->setReadDataOnly(true)->setLoadSheetsOnly('Soal');
        try {
            $workbook = $reader->load($path);
        } catch (ReaderException|\ValueError $exception) {
            throw ValidationException::withMessages(['spreadsheet' => 'File Excel tidak dapat dibaca. Gunakan template .xlsx.']);
        }

        try {
            $sheet = $workbook->getSheetByName('Soal');
            if (! $sheet || $sheet->rangeToArray('A1:H1', null, false, false)[0] !== self::COLUMNS) {
                throw ValidationException::withMessages(['spreadsheet' => 'Pertahankan nama sheet Soal dan semua judul kolom template.']);
            }
            $difficultyColumn = trim((string) $sheet->getCell('I1')->getValue());
            if ($difficultyColumn !== '' && $difficultyColumn !== 'Kesulitan') {
                throw ValidationException::withMessages(['spreadsheet' => 'Kolom I opsional harus berjudul Kesulitan.']);
            }
            $lastRow = $sheet->getHighestDataRow();
            if ($lastRow > 501) {
                throw ValidationException::withMessages(['spreadsheet' => 'Maksimum 500 baris soal per unggahan.']);
            }
            $records = [];
            $errors = [];
            for ($row = 2; $row <= $lastRow; $row++) {
                try {
                    $cells = [];
                    foreach (range('A', $difficultyColumn === 'Kesulitan' ? 'I' : 'H') as $column) {
                        $cell = $sheet->getCell($column.$row);
                        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                            throw ValidationException::withMessages(['spreadsheet' => 'Gunakan nilai teks atau angka tanpa rumus.']);
                        }
                        $value = $cell->getValue();
                        $cells[] = $value instanceof RichText ? trim($value->getPlainText()) : trim((string) $value);
                    }
                    if (implode('', $cells) === '') {
                        continue;
                    }
                    [$type, $prompt, $options, $key, $weight, $explanation, $reference, $active] = $cells;
                    $difficulty = match (mb_strtolower($cells[8] ?? '')) {
                        '', 'dasar', 'basic' => 'basic',
                        'menengah', 'intermediate' => 'intermediate',
                        'lanjut', 'advanced' => 'advanced',
                        default => throw ValidationException::withMessages(['difficulty' => 'Kesulitan harus Dasar, Menengah, atau Lanjut.']),
                    };
                    $active = mb_strtolower($active);
                    if (! in_array($active, ['', 'ya', 'tidak'], true)) {
                        throw ValidationException::withMessages(['active' => 'Isi Aktif dengan Ya atau Tidak.']);
                    }
                    $records[] = $this->writer->validate([
                        'type' => mb_strtolower($type), 'prompt' => $prompt, 'options' => $options, 'difficulty' => $difficulty,
                        'key' => $key, 'weight' => $weight, 'position' => 1,
                        'explanation' => $explanation === '' ? null : $explanation,
                        'reference_material' => $reference === '' ? null : $reference,
                        'active' => $active !== 'tidak',
                    ]);
                } catch (ValidationException $exception) {
                    $errors[] = 'Baris '.$row.' — '.implode(' ', array_merge(...array_values($exception->errors())));
                    if (count($errors) === 20) {
                        break;
                    }
                }
            }
        } finally {
            $workbook->disconnectWorksheets();
        }
        if ($errors || ! $records) {
            throw ValidationException::withMessages(['spreadsheet' => $errors ?: ['Sheet Soal belum berisi soal.']]);
        }

        DB::transaction(function () use ($exam, $records) {
            $exam = Exam::lockForUpdate()->findOrFail($exam->id);
            $position = (int) $exam->questions()->max('position');
            if ($position + count($records) > 10000) {
                throw ValidationException::withMessages(['spreadsheet' => 'Urutan soal akan melebihi 10000.']);
            }
            foreach ($records as $record) {
                $record['attributes']['position'] = ++$position;
                $this->writer->write($exam, $record);
            }
        }, 3);

        return count($records);
    }

    private function checkArchive(string $path): void
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['spreadsheet' => 'File harus berupa Excel .xlsx yang valid.']);
        }
        try {
            $total = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $total += $archive->statIndex($index)['size'];
                if ($total > 12 * 1024 * 1024 || $archive->numFiles > 250) {
                    throw ValidationException::withMessages(['spreadsheet' => 'Struktur file Excel terlalu besar. Salin soal ke template baru.']);
                }
            }
        } finally {
            $archive->close();
        }
    }
}
