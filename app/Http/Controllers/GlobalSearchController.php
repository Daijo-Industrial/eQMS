<?php

namespace App\Http\Controllers;

use App\Enums\RevisionState;
use App\Models\ChangeRequest;
use App\Models\Drawing;
use App\Models\Part;
use App\Models\PpapPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = auth()->user();
        $isSupplier = $user && $user->hasRole('supplier') && ! $user->isAdmin();
        $isProductionOnly = $user && $user->hasRole('production') && ! $user->hasAnyRole(['admin', 'engineering', 'quality_engineer']);

        $results = [];

        if (! $isSupplier) {
            $parts = Part::query()
                ->when($isProductionOnly, fn ($query) => $query->whereHas('revisions', fn ($r) => $r->where('state', RevisionState::RELEASED->value)))
                ->where(fn ($sub) => $sub->where('part_number', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
                ->limit(5)
                ->get();

            foreach ($parts as $part) {
                $results[] = [
                    'type' => 'Part',
                    'title' => "{$part->part_number} — {$part->name}",
                    'subtitle' => "Rev {$part->revision}",
                    'url' => route('parts.show', $part),
                ];
            }

            if (! $isProductionOnly) {
                $drawings = Drawing::query()
                    ->where(fn ($sub) => $sub->where('drawing_number', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%"))
                    ->limit(5)
                    ->get();

                foreach ($drawings as $drawing) {
                    $results[] = [
                        'type' => 'Drawing',
                        'title' => "{$drawing->drawing_number} — {$drawing->title}",
                        'subtitle' => 'Engineering Drawing',
                        'url' => route('drawings.show', $drawing),
                    ];
                }

                $crs = ChangeRequest::query()
                    ->where(fn ($sub) => $sub->where('cr_number', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%"))
                    ->limit(5)
                    ->get();

                foreach ($crs as $cr) {
                    $results[] = [
                        'type' => 'ECR',
                        'title' => ($cr->cr_number ?? "ECR #{$cr->id}")." — {$cr->title}",
                        'subtitle' => '4M Engineering Change',
                        'url' => route('change-requests.show', $cr),
                    ];
                }
            }
        }

        if ($user && ($user->isAdmin() || $user->hasAnyRole(['engineering', 'quality_engineer', 'supplier']))) {
            $ppaps = PpapPackage::with('part')
                ->when($isSupplier, fn ($query) => $query->where('supplier_id', $user->supplier_id ?? 0))
                ->whereHas('part', fn ($p) => $p->where('part_number', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
                ->limit(5)
                ->get();

            foreach ($ppaps as $ppap) {
                $results[] = [
                    'type' => 'PPAP',
                    'title' => ($ppap->part?->part_number ?? "PPAP #{$ppap->id}")." — Level {$ppap->level}",
                    'subtitle' => '18-Element PPAP Vault',
                    'url' => route('ppap.show', $ppap),
                ];
            }
        }

        return response()->json(['results' => array_slice($results, 0, 15)]);
    }
}
