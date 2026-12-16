<?php

namespace App\Models\Operational;

use App\Enums\Operational\TroubleCategory;
use App\Traits\ActivityLogs;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property TroubleCategory $category
 * @property string $name
 * @property string|null $group_name
 */
class TroubleCompany extends Model
{
    use ActivityLogs;
    use HasUuids;

    protected $fillable = [
        'category',
        'name',
        'group_name',
    ];

    protected function casts(): array
    {
        return [
            'category' => TroubleCategory::class,
        ];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(TroubleContact::class, 'company_id');
    }

    /**
     * Daftar kontak satu jenis untuk keperluan form ("phone", "email", "portal").
     *
     * @return array<int, array{value: string, name: ?string, title: ?string}>
     */
    public function contactsInput(string $type): array
    {
        $column = self::contactColumn($type);

        if ($column === null) {
            return [];
        }

        return $this->contacts
            ->where('type', $type)
            ->map(function (TroubleContact $contact) use ($column): array {
                $value = $contact->{$column};

                return [
                    'value' => \is_array($value) ? (string) ($value[0] ?? '') : (string) $value,
                    'name' => $contact->name,
                    'title' => $contact->contact_category,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Ganti seluruh kontak per jenis dengan data form terbaru.
     *
     * @param  array<string, array<int, array{value?: ?string, name?: ?string, title?: ?string}>>  $groups
     */
    public function syncContacts(array $groups): void
    {
        foreach (['phone', 'email', 'portal'] as $type) {
            $this->contacts()->where('type', $type)->delete();

            $column = self::contactColumn($type);

            foreach ($groups[$type] ?? [] as $item) {
                $value = trim((string) ($item['value'] ?? ''));

                if ($value === '') {
                    continue;
                }

                $this->contacts()->create([
                    'type' => $type,
                    $column => [$value],
                    'name' => $item['name'] ?? null,
                    'contact_category' => $item['title'] ?? null,
                ]);
            }
        }

        $this->unsetRelation('contacts');
    }

    private static function contactColumn(string $type): ?string
    {
        return match ($type) {
            'phone' => 'phone',
            'email' => 'email',
            'portal' => 'portal_link',
            default => null,
        };
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(TroubleProcedure::class, 'company_id')->orderBy('sort_order');
    }
}
