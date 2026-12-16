<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $description = (string) $request->input('description', '');
        $subjectType = (string) $request->input('subject_type', '');
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $query = Activity::query()->with(['causer', 'subject']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('subject_type', 'like', "%{$search}%")
                    ->orWhere('log_name', 'like', "%{$search}%")
                    ->orWhere('properties', 'like', "%{$search}%")
                    ->orWhereHas('causer', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        if ($description !== '') {
            $query->where('description', $description);
        }
        if ($subjectType !== '') {
            $query->where('subject_type', $subjectType);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $records->getCollection()->transform(function (Activity $item) {
            $subject = $item->subject;
            $props = $item->properties?->toArray() ?? [];
            $attrs = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
            $old = is_array($props['old'] ?? null) ? $props['old'] : [];

            $target = '-';
            if ($subject && isset($subject->name)) {
                $target = (string) $subject->name;
            } elseif (isset($attrs['name'])) {
                $target = (string) $attrs['name'];
            } elseif ($item->subject_id) {
                $target = '#' . substr((string) $item->subject_id, 0, 8);
            }

            return [
                'id' => $item->id,
                'created_at' => $item->created_at?->toDateTimeString(),
                'causer_name' => $item->causer?->name ?? 'Sistem',
                'description' => $item->description,
                'subject_type' => $item->subject_type,
                'model_label' => $item->subject_type ? class_basename($item->subject_type) : '-',
                'target_record' => $target,
                'log_name' => $item->log_name,
                'attributes' => $attrs,
                'old' => $old,
            ];
        });

        $subjectOptions = Activity::query()
            ->distinct()
            ->whereNotNull('subject_type')
            ->pluck('subject_type')
            ->map(fn (string $type) => [
                'value' => $type,
                'label' => class_basename($type),
            ])
            ->sortBy('label')
            ->values()
            ->all();

        return Inertia::render('Admin/AuditLogs', [
            'records' => $records,
            'subjectOptions' => $subjectOptions,
            'filters' => [
                'search' => $search,
                'description' => $description,
                'subject_type' => $subjectType,
                'per_page' => $perPage,
            ],
        ]);
    }
}
