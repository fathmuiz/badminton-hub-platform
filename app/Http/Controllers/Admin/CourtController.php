<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourtController extends Controller
{
    use SharesGorViewData;

    public function index(): View
    {
        $data = $this->baseViewData();
        $data['courts'] = Court::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Court $c): array => $c->toFrontendArray())
            ->all();

        return view('pages.admin.courts', $data);
    }

    public function store(Request $request): JsonResponse
    {
        $name = $request->input('name');
        if (is_string($name)) {
            $request->merge(['name' => trim($name)]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', Rule::in(Court::ALLOWED_NAMES), Rule::unique('courts', 'name')->whereNull('deleted_at')],
            'price_per_hour' => ['required', 'integer', Rule::in([Court::PRICE_PER_HOUR])],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'string', 'max:500'],
        ]);

        $court = Court::query()->create([
            'name' => trim($validated['name']),
            'price_per_hour' => Court::PRICE_PER_HOUR,
            'description' => isset($validated['description']) ? trim($validated['description']) : '',
            'image' => $validated['image'] ?? '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Lapangan berhasil ditambahkan.',
            'court' => $court->toFrontendArray(),
        ], 201);
    }

    public function update(Request $request, Court $court): JsonResponse
    {
        $name = $request->input('name');
        if (is_string($name)) {
            $request->merge(['name' => trim($name)]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', Rule::in(Court::ALLOWED_NAMES), Rule::unique('courts', 'name')->ignore($court->id)->whereNull('deleted_at')],
            'price_per_hour' => ['required', 'integer', Rule::in([Court::PRICE_PER_HOUR])],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $court->update([
            'name' => trim($validated['name']),
            'price_per_hour' => Court::PRICE_PER_HOUR,
            'description' => isset($validated['description']) ? trim($validated['description']) : $court->description,
            'image' => $validated['image'] ?? $court->image,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $court->is_active,
        ]);

        return response()->json([
            'message' => 'Data lapangan berhasil diperbarui.',
            'court' => $court->fresh()->toFrontendArray(),
        ]);
    }

    public function toggle(Court $court): JsonResponse
    {
        $court->update([
            'is_active' => ! $court->is_active,
        ]);

        return response()->json([
            'message' => 'Status lapangan berhasil diubah.',
            'court' => $court->fresh()->toFrontendArray(),
        ]);
    }

    public function destroy(Court $court): JsonResponse
    {
        $court->delete();

        return response()->json([
            'message' => 'Lapangan berhasil dihapus.',
        ]);
    }
}
