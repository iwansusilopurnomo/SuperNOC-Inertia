<?php

namespace App\Models\Operational;

use App\Traits\ActivityLogs;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $company_id
 * @property int $sort_order
 * @property string $title
 * @property string|null $description
 * @property string|null $image_path
 */
class TroubleProcedure extends Model
{
    use ActivityLogs;
    use HasUuids;

    protected $fillable = [
        'company_id',
        'sort_order',
        'title',
        'description',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(TroubleCompany::class, 'company_id');
    }
}
