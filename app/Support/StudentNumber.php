<?php

namespace App\Support;

use App\Models\Department;
use App\Models\Student;
use Illuminate\Validation\ValidationException;

class StudentNumber
{
    private const PREFIXES = [
        'CNTT' => '200123',
        'KT' => '200112',
        'CNTP' => '200331',
        'CNHH' => '200322',
        'NN' => '200231',
    ];

    /**
     * Reserve consecutive numbers inside the transaction that saves the students.
     *
     * @return list<string>
     */
    public static function allocate(?int $departmentId, int $count = 1, string $field = 'class_id'): array
    {
        $department = Department::query()->lockForUpdate()->find($departmentId);
        $prefix = self::prefix($department);

        if ($prefix === null) {
            throw ValidationException::withMessages([
                $field => 'Vui lòng chọn khoa đã được cấu hình tiền tố MSSV.',
            ]);
        }

        $lastSequence = (int) $department->last_student_sequence;

        // Imported codes can be newer than the saved sequence. A locking read
        // uses the latest committed numbers even in a repeatable-read transaction.
        if ($lastSequence < 9999) {
            $latestCode = Student::query()
                ->whereBetween('student_code', [$prefix.sprintf('%04d', $lastSequence + 1), $prefix.'9999'])
                ->whereRaw('LENGTH(student_code) = 10')
                ->orderByDesc('student_code')
                ->lockForUpdate()
                ->pluck('student_code')
                ->first(fn (string $code) => preg_match('/\A[0-9]{10}\z/', $code) === 1);

            if ($latestCode !== null) {
                $lastSequence = (int) substr($latestCode, 6);
            }
        }

        $end = $lastSequence + $count;

        if ($end > 9999) {
            throw ValidationException::withMessages([
                $field => 'Khoa đã hết số thứ tự MSSV trong dãy 0001 đến 9999.',
            ]);
        }

        $department->last_student_sequence = $end;
        $department->save();

        return array_map(
            fn (int $sequence) => $prefix.sprintf('%04d', $sequence),
            range($lastSequence + 1, $end),
        );
    }

    /** @param iterable<string> $codes */
    public static function rememberIssuedCodes(?int $departmentId, iterable $codes): void
    {
        $department = Department::query()->lockForUpdate()->find($departmentId);
        $prefix = self::prefix($department);

        if ($prefix === null) {
            return;
        }

        $lastSequence = (int) $department->last_student_sequence;

        foreach ($codes as $code) {
            if (str_starts_with($code, $prefix) && preg_match('/\A[0-9]{10}\z/', $code) === 1) {
                $lastSequence = max($lastSequence, (int) substr($code, 6));
            }
        }

        if ($lastSequence > (int) $department->last_student_sequence) {
            $department->last_student_sequence = $lastSequence;
            $department->save();
        }
    }

    private static function prefix(?Department $department): ?string
    {
        return self::PREFIXES[strtoupper($department?->department_code ?? '')] ?? null;
    }
}
