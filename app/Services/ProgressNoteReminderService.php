<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\ProgressNote;
use App\Models\ProgressNoteReminder;
use Illuminate\Support\Facades\DB;

class ProgressNoteReminderService
{
    public function sendDueFollowUpReminders(): int
    {
        $today = today();
        $dueToday = $today->toDateString();
        $upcomingDate = $today->copy()->addDays(7)->toDateString();
        $overdueDate = $today->copy()->subDay()->toDateString();
        $sent = 0;

        ProgressNote::query()
            ->with('user')
            ->where('follow_up_status', 'menunggu')
            ->where(function ($query) use ($dueToday, $upcomingDate, $overdueDate): void {
                $query->whereDate('follow_up_at', $dueToday)
                    ->orWhereDate('follow_up_at', $upcomingDate)
                    ->orWhereDate('follow_up_at', $overdueDate);
            })
            ->orderBy('id')
            ->chunkById(100, function ($notes) use ($dueToday, $upcomingDate, $overdueDate, &$sent): void {
                foreach ($notes as $note) {
                    $dueDate = $note->follow_up_at->format('Y-m-d');
                    $type = match ($dueDate) {
                        $upcomingDate => 'upcoming',
                        $dueToday => 'due_today',
                        $overdueDate => 'overdue',
                    };
                    $sent += $this->sendReminder($note, $dueDate, $type) ? 1 : 0;
                }
            });

        return $sent;
    }

    private function sendReminder(ProgressNote $note, string $dueDate, string $type): bool
    {
        return DB::transaction(function () use ($note, $dueDate, $type): bool {
            $inserted = ProgressNoteReminder::query()->insertOrIgnore([
                'progress_note_id' => $note->getKey(),
                'due_date' => $dueDate,
                'reminder_type' => $type,
                'notified_at' => now(),
            ]);

            if ($inserted === 0) {
                return false;
            }

            $label = match ($type) {
                'upcoming' => 'akan jatuh tempo dalam 7 hari',
                'due_today' => 'jatuh tempo hari ini',
                'overdue' => 'terlambat sejak kemarin',
            };
            $namaSiswa = $note->user?->name ?? 'Siswa';

            Notifikasi::create([
                'id_penerima' => $note->created_by,
                'tipe' => 'catatan_tindak_lanjut',
                'isi' => "Tindak lanjut catatan perkembangan {$namaSiswa} {$label} ({$dueDate}). Periksa menu Catatan Perkembangan.",
                'dikirim_pada' => now(),
                'dibaca_pada' => null,
            ]);

            return true;
        });
    }
}
