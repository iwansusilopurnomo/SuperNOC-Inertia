<?php

namespace App\Filament\Resources\PerubahanDataPelanggans\Pages;

use App\Filament\Resources\PerubahanDataPelanggans\PerubahanDataPelangganResource;
use App\Models\PerubahanDataPelanggan;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditPerubahanDataPelanggan extends EditRecord
{
    protected static string $resource = PerubahanDataPelangganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function normalizeForComparison(mixed $value): string
    {
        if (is_array($value)) {
            $value = array_values($value);
            sort($value);
            return json_encode($value) ?: '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim((string) ($value ?? ''));
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $oldAttachments = is_array($record->attachments)
            ? $record->attachments
            : (is_string($record->attachments) ? json_decode($record->attachments, true) ?? [] : []);

        $submittedAttachments = array_values(array_filter(
            is_array($data['attachments'] ?? null) ? $data['attachments'] : []
        ));

        $mergedAttachments = array_values(
            array_unique(array_filter(array_merge($oldAttachments, $submittedAttachments)))
        );

        $skipFields = ['id', 'created_at', 'updated_at', 'attachments', 'nomor_form', 'created_by', 'status'];
        $original   = $record->toArray();

        $hasNonAttachmentChanges = false;
        foreach ($data as $key => $value) {
            if (in_array($key, $skipFields)) {
                continue;
            }

            $originalValue = $original[$key] ?? null;

            if ($key === 'tanggal_efektif') {
                $origDate = $originalValue ? date('Y-m-d', strtotime((string) $originalValue)) : null;
                $newDate  = $value ? date('Y-m-d', strtotime((string) $value)) : null;
                if ($origDate !== $newDate) {
                    $hasNonAttachmentChanges = true;
                    break;
                }
                continue;
            }

            $normalizedOriginal = $this->normalizeForComparison($originalValue);
            $normalizedNew      = $this->normalizeForComparison($value);

            if ($normalizedOriginal !== $normalizedNew) {
                $hasNonAttachmentChanges = true;
                break;
            }
        }

        if (! $hasNonAttachmentChanges) {
            $record->update([
                'attachments' => $mergedAttachments,
                'status'      => $data['status'] ?? $record->status,
            ]);
            return $record;
        }

        $originalNomor = $record->nomor_form ?? null;

        if (! $originalNomor) {
            $offset    = 79;
            $rowNumber = PerubahanDataPelanggan::where('id', '<=', $record->id)->count();
            $seq       = $rowNumber + $offset;

            $tanggal     = $record->created_at ?? now();
            $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            $romanMonth  = $romanMonths[$tanggal->month - 1];
            $year        = $tanggal->year;

            $originalNomor = sprintf('%03d/FPDP-GMDP/%s/%d', $seq, $romanMonth, $year);
            $record->update(['nomor_form' => $originalNomor]);
        }

        preg_match('/^(\d+)/', (string) $originalNomor, $parts);
        $base = $parts[1] ?? (string) $originalNomor;

        $lastRevision = PerubahanDataPelanggan::where('nomor_form', 'like', $base . '.%')
            ->get()
            ->map(function ($item) {
                preg_match('/^(\d+)\.(\d+)/', (string) $item->nomor_form, $m);
                return isset($m[2]) ? (int) $m[2] : 0;
            })
            ->max();

        $suffix = ($lastRevision ?? 0) + 1;

        $tanggal     = now();
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $romanMonth  = $romanMonths[$tanggal->month - 1];
        $year        = $tanggal->year;

        $data['nomor_form']  = $base . '.' . $suffix . '/FPDP-GMDP/' . $romanMonth . '/' . $year;
        $data['created_by']  = Auth::id();
        $data['status']      = $data['status'] ?? 'pending';
        $data['attachments'] = $mergedAttachments;

        foreach ($original as $key => $value) {
            if (in_array($key, ['id', 'created_at', 'updated_at'])) {
                continue;
            }
            if (! array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
                $data[$key] = $value;
            }
        }

        unset($data['id'], $data['created_at'], $data['updated_at']);

        return PerubahanDataPelanggan::create($data);
    }
}