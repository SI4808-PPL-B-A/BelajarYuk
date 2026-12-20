<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GradeCsvImportService
{
    private const HEADERS = ['email_siswa', 'activity', 'score', 'reason'];

    private const MAX_ROWS = 500;

    public function import(UploadedFile $file, int $editorId): int
    {
        $rows = $this->readRows($file);
        $validatedRows = $this->validateRows($rows);
        $students = $this->findStudents($validatedRows);

        $unknownEmails = [];
        foreach ($validatedRows as $row) {
            if (! isset($students[strtolower($row['email_siswa'])])) {
                $unknownEmails[] = "Baris {$row['line']}: email tidak terdaftar sebagai siswa.";
            }
        }
        if ($unknownEmails !== []) {
            throw ValidationException::withMessages(['file' => $unknownEmails]);
        }

        return DB::transaction(function () use ($validatedRows, $students, $editorId): int {
            foreach ($validatedRows as $row) {
                $student = $students[strtolower($row['email_siswa'])];
                $grade = Grade::create([
                    'user_id' => $student->id,
                    'activity' => $row['activity'],
                    'score' => (int) $row['score'],
                    'reason' => $row['reason'],
                ]);

                GradeHistory::create([
                    'grade_id' => $grade->getKey(),
                    'student_after_id' => $student->id,
                    'student_after_name' => $student->name,
                    'activity_after' => $grade->activity,
                    'score_after' => $grade->score,
                    'reason_change' => $grade->reason,
                    'action' => 'created',
                    'changed_by' => $editorId,
                    'changed_at' => now(),
                ]);
            }

            return count($validatedRows);
        });
    }

    private function readRows(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        try {
            $headers = fgetcsv($handle, 0, ';', '"', '\\');
            if (! is_array($headers)) {
                throw ValidationException::withMessages([
                    'file' => 'File CSV harus memiliki baris header.',
                ]);
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
            if ($headers !== self::HEADERS) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV harus berurutan: email_siswa;activity;score;reason.',
                ]);
            }

            $rows = [];
            $line = 1;
            while (($values = fgetcsv($handle, 0, ';', '"', '\\')) !== false) {
                $line++;
                if ($values === [null] || (count($values) === 1 && trim((string) $values[0]) === '')) {
                    continue;
                }
                if (count($values) !== count(self::HEADERS)) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$line}: jumlah kolom harus ".count(self::HEADERS).'.',
                    ]);
                }
                if (count($rows) >= self::MAX_ROWS) {
                    throw ValidationException::withMessages([
                        'file' => 'Impor dibatasi maksimal 500 baris data.',
                    ]);
                }

                $rows[] = array_combine(self::HEADERS, array_map(
                    fn ($value) => trim((string) $value),
                    $values
                )) + ['line' => $line];
            }

            if ($rows === []) {
                throw ValidationException::withMessages([
                    'file' => 'File CSV belum memiliki baris nilai untuk diimpor.',
                ]);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function validateRows(array $rows): array
    {
        $validatedRows = [];
        $errors = [];

        foreach ($rows as $row) {
            $validator = Validator::make(
                $row,
                [
                    'email_siswa' => ['required', 'email', 'max:255'],
                    'activity' => ['required', 'string', 'max:255'],
                    'score' => ['required', 'integer', 'min:0', 'max:100'],
                    'reason' => ['required', 'string', 'max:255'],
                ],
                [],
                [
                    'email_siswa' => 'email siswa',
                    'activity' => 'aktivitas',
                    'score' => 'nilai',
                    'reason' => 'alasan',
                ]
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "Baris {$row['line']}: {$message}";
                }

                continue;
            }

            $validatedRows[] = $validator->validated() + ['line' => $row['line']];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return $validatedRows;
    }

    private function findStudents(array $rows): array
    {
        $emails = array_values(array_unique(array_map(
            fn ($row) => strtolower($row['email_siswa']),
            $rows
        )));

        return User::query()
            ->where('role', 'siswa')
            ->whereIn(DB::raw('LOWER(email)'), $emails)
            ->get(['id', 'name', 'email'])
            ->keyBy(fn (User $student) => strtolower($student->email))
            ->all();
    }
}
