<?php

namespace App\Models\Operational;

use App\Enums\Operational\TroubleCategory;
use App\Traits\ActivityLogs;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $company_id
 * @property TroubleCategory $category
 * @property string|null $company
 * @property string|null $group_name
 * @property array|null $phone
 * @property array|null $email
 * @property array|null $portal_link
 */
class TroubleContact extends Model
{
    use ActivityLogs;
    use HasUuids;

    protected $fillable = [
        'company_id',
        'category',
        'company',
        'type',
        'name',
        'contact_category',
        'group_name',
        'phone',
        'email',
        'portal_link',
    ];

    protected function casts(): array
    {
        return [
            'category' => TroubleCategory::class,
            'phone' => 'array',
            'email' => 'array',
            'portal_link' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $contact): void {
            $company = $contact->troubleCompany;

            if ($company === null) {
                return;
            }

            $contact->category = $company->category;
            $contact->company = $company->name;
        });
    }

    public function troubleCompany(): BelongsTo
    {
        return $this->belongsTo(TroubleCompany::class, 'company_id');
    }

    public function setPhoneAttribute(mixed $value): void
    {
        $this->attributes['phone'] = json_encode(self::toArrayValue($value));
    }

    public function setEmailAttribute(mixed $value): void
    {
        $this->attributes['email'] = json_encode(self::toArrayValue($value));
    }

    public function setPortalLinkAttribute(mixed $value): void
    {
        $this->attributes['portal_link'] = json_encode(self::toArrayValue($value));
    }

    private static function toArrayValue(mixed $value): array
    {
        if (\is_array($value)) {
            $items = array_map(
                fn ($item) => \is_array($item) ? ($item['value'] ?? '') : (string) $item,
                $value,
            );

            return array_values(array_filter($items));
        }

        if (\is_string($value) && trim($value) !== '') {
            return array_values(array_filter(array_map('trim', explode("\n", $value))));
        }

        return [];
    }

    public function getPhoneDisplayAttribute(): string
    {
        return $this->flattenJsonArray('phone');
    }

    public function getEmailDisplayAttribute(): string
    {
        return $this->flattenJsonArray('email');
    }

    public function getPortalLinkDisplayAttribute(): string
    {
        return $this->flattenJsonArray('portal_link');
    }

    private function flattenJsonArray(string $key): string
    {
        $value = $this->attributes[$key] ?? null;

        if (\is_null($value)) {
            return '-';
        }

        $decoded = \is_string($value) ? json_decode($value, true) : $value;

        if (! \is_array($decoded)) {
            return '-';
        }

        $items = array_map(
            fn ($item) => \is_array($item) ? ($item['value'] ?? json_encode($item)) : (string) $item,
            $decoded,
        );

        return implode(', ', array_filter($items));
    }
}
