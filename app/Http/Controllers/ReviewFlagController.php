<?php

namespace App\Http\Controllers;

use App\Models\ControlPlan;
use App\Models\Pfmea;
use App\Models\PpapPackage;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ReviewFlagController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function acknowledge(Request $request)
    {
        $data = $request->validate([
            'entity_type' => 'required|in:Pfmea,ControlPlan,PpapPackage',
            'entity_id' => 'required|integer',
        ]);

        $modelClass = match ($data['entity_type']) {
            'Pfmea' => Pfmea::class,
            'ControlPlan' => ControlPlan::class,
            'PpapPackage' => PpapPackage::class,
        };

        $entity = $modelClass::findOrFail($data['entity_id']);
        $previousReason = $entity->review_reason;

        $entity->update([
            'needs_review' => false,
            'review_reason' => null,
        ]);

        $this->auditService->log(
            'review_acknowledged',
            $data['entity_type'],
            $entity->id,
            null,
            'Review flag cleared'.($previousReason ? " (was: {$previousReason})" : '')
        );

        if ($request->expectsJson()) {
            return response()->json(['acknowledged' => true]);
        }

        return back()->with('success', 'Review flag cleared and recorded in the audit trail.');
    }
}
