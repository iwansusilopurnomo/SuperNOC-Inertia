<?php

namespace App\Http\Controllers\Operational;

use App\Enums\Operational\TroubleCategory;
use App\Http\Controllers\Controller;
use App\Models\Operational\TroubleCompany;
use App\Models\Operational\TroubleProcedure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TroubleDirectoryController extends Controller
{
    public function index(Request $request): Response
    {
        $category = trim((string) $request->input('category', ''));
        $search = trim((string) $request->input('search', ''));

        $countsByCategory = TroubleCompany::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $query = TroubleCompany::query()
            ->with(['contacts', 'procedures'])
            ->orderBy('category')
            ->orderBy('name');

        if ($category !== '' && TroubleCategory::tryFrom($category) !== null) {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $this->applySearchFilter($query, $search);
        }

        $companies = $query->get()->map(fn (TroubleCompany $company) => $this->serializeCompany($company))->values();

        $categories = collect(TroubleCategory::cases())->map(fn (TroubleCategory $case) => [
            'value' => $case->value,
            'label' => $case->getLabel(),
            'description' => $case->getDescription(),
            'color' => $case->getColor(),
            'count' => (int) ($countsByCategory[$case->value] ?? 0),
        ])->values();

        return Inertia::render('Operational/TroubleDirectory', [
            'companies' => $companies,
            'categories' => $categories,
            'totalCompanies' => (int) $countsByCategory->sum(),
            'filters' => [
                'category' => $category,
                'search' => $search,
            ],
        ]);
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $validated = $this->validateCompany($request);

        DB::transaction(function () use ($validated): void {
            $company = TroubleCompany::create([
                'category' => $validated['category'],
                'name' => $validated['name'],
                'group_name' => $validated['group_name'] ?: null,
            ]);

            $company->syncContacts($validated['contacts']);
        });

        return back()->with('success', 'Data kontak eskalasi berhasil ditambahkan.');
    }

    public function updateCompany(Request $request, TroubleCompany $troubleCompany): RedirectResponse
    {
        $validated = $this->validateCompany($request, $troubleCompany);

        DB::transaction(function () use ($troubleCompany, $validated): void {
            $troubleCompany->update([
                'category' => $validated['category'],
                'name' => $validated['name'],
                'group_name' => $validated['group_name'] ?: null,
            ]);

            $troubleCompany->syncContacts($validated['contacts']);
        });

        return back()->with('success', 'Data kontak eskalasi berhasil diperbarui.');
    }

    public function destroyCompany(TroubleCompany $troubleCompany): RedirectResponse
    {
        $troubleCompany->loadMissing('procedures');

        foreach ($troubleCompany->procedures as $procedure) {
            $this->deleteProcedureImage($procedure->image_path);
        }

        DB::transaction(function () use ($troubleCompany): void {
            $troubleCompany->contacts()->delete();
            $troubleCompany->delete();
        });

        return back()->with('success', 'Data vendor/partner dan SOP terkait berhasil dihapus.');
    }

    public function storeProcedure(Request $request, TroubleCompany $troubleCompany): RedirectResponse
    {
        $validated = $this->validateProcedure($request);
        $nextOrder = (int) ($troubleCompany->procedures()->max('sort_order') ?? 0) + 1;

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('trouble-procedures', 'public')
            : null;

        $troubleCompany->procedures()->create([
            'sort_order' => $validated['sort_order'] ?? $nextOrder,
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'image_path' => $imagePath,
        ]);

        return back()->with('success', 'Langkah SOP berhasil ditambahkan.');
    }

    public function updateProcedure(Request $request, TroubleProcedure $troubleProcedure): RedirectResponse
    {
        $validated = $this->validateProcedure($request);
        $imagePath = $troubleProcedure->image_path;

        if ($request->boolean('remove_image') && $imagePath !== null) {
            $this->deleteProcedureImage($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteProcedureImage($imagePath);
            $imagePath = $request->file('image')->store('trouble-procedures', 'public');
        }

        $troubleProcedure->update([
            'sort_order' => $validated['sort_order'] ?? $troubleProcedure->sort_order,
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'image_path' => $imagePath,
        ]);

        return back()->with('success', 'Langkah SOP berhasil diperbarui.');
    }

    public function destroyProcedure(TroubleProcedure $troubleProcedure): RedirectResponse
    {
        $this->deleteProcedureImage($troubleProcedure->image_path);
        $troubleProcedure->delete();

        return back()->with('success', 'Langkah SOP berhasil dihapus.');
    }

    private function applySearchFilter($query, string $search): void
    {
        $query->where(function ($builder) use ($search): void {
            $builder->where('name', 'like', "%{$search}%")
                ->orWhere('group_name', 'like', "%{$search}%")
                ->orWhereHas('contacts', function ($contactQuery) use ($search): void {
                    $contactQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('contact_category', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('portal_link', 'like', "%{$search}%");
                })
                ->orWhereHas('procedures', function ($procedureQuery) use ($search): void {
                    $procedureQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCompany(Request $request, ?TroubleCompany $ignore = null): array
    {
        $categoryValues = array_map(fn (TroubleCategory $c) => $c->value, TroubleCategory::cases());

        $uniqueNameRule = Rule::unique('trouble_companies', 'name')
            ->where(fn ($query) => $query->where('category', (string) $request->input('category')));

        if ($ignore !== null) {
            $uniqueNameRule->ignore($ignore->id);
        }

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in($categoryValues)],
            'name' => ['required', 'string', 'max:255', $uniqueNameRule],
            'group_name' => ['nullable', 'string', 'max:255'],
            'contacts' => ['nullable', 'array'],
            'contacts.phone' => ['nullable', 'array'],
            'contacts.phone.*.value' => ['nullable', 'string', 'max:255'],
            'contacts.phone.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.phone.*.title' => ['nullable', 'string', 'max:255'],
            'contacts.email' => ['nullable', 'array'],
            'contacts.email.*.value' => ['nullable', 'string', 'max:255'],
            'contacts.email.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.email.*.title' => ['nullable', 'string', 'max:255'],
            'contacts.portal' => ['nullable', 'array'],
            'contacts.portal.*.value' => ['nullable', 'string', 'max:500'],
            'contacts.portal.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.portal.*.title' => ['nullable', 'string', 'max:255'],
        ], [
            'name.unique' => 'Nama vendor/partner sudah terdaftar pada kategori ini.',
        ]);

        $validated['contacts'] = [
            'phone' => $validated['contacts']['phone'] ?? [],
            'email' => $validated['contacts']['email'] ?? [],
            'portal' => $validated['contacts']['portal'] ?? [],
        ];

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProcedure(Request $request): array
    {
        return $request->validate([
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCompany(TroubleCompany $company): array
    {
        $phones = $company->contactsInput('phone');
        $emails = $company->contactsInput('email');
        $portals = $company->contactsInput('portal');

        return [
            'id' => $company->id,
            'category' => $company->category->value,
            'category_label' => $company->category->getLabel(),
            'category_color' => $company->category->getColor(),
            'name' => $company->name,
            'group_name' => $company->group_name,
            'contacts' => [
                'phone' => $phones,
                'email' => $emails,
                'portal' => $portals,
            ],
            'contacts_count' => count($phones) + count($emails) + count($portals),
            'procedures' => $company->procedures->map(fn (TroubleProcedure $procedure) => [
                'id' => $procedure->id,
                'company_id' => $procedure->company_id,
                'sort_order' => $procedure->sort_order,
                'title' => $procedure->title,
                'description' => $procedure->description,
                'image_path' => $procedure->image_path,
                'image_url' => $procedure->image_path ? Storage::disk('public')->url($procedure->image_path) : null,
            ])->values()->all(),
            'procedures_count' => $company->procedures->count(),
            'updated_at' => $company->updated_at?->toIso8601String(),
        ];
    }

    private function deleteProcedureImage(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
