<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Part;
use App\Models\ChangeRequest;
use App\Models\User;
use Carbon\Carbon;
use ZipArchive;
use SimpleXMLElement;
use Exception;

class EcnImportService
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
    }

    /**
     * Import ECN records from an Excel workbook (.xlsx)
     *
     * @param string $filePath
     * @param int|null $userId
     * @return array
     * @throws Exception
     */
    public function importFromFile(string $filePath, ?int $userId = null): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Could not open Excel archive: {$filePath}");
        }

        // 1. Read shared strings table
        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $ssXml = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            foreach ($ssXml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } elseif (isset($si->r)) {
                    $text = '';
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                    $sharedStrings[] = $text;
                } else {
                    $sharedStrings[] = '';
                }
            }
        }

        // 2. Read sheet1
        $sheetXmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (!$sheetXmlContent) {
            throw new Exception("Could not read sheet data from Excel file.");
        }

        $sheetXml = simplexml_load_string($sheetXmlContent);

        // Find or create default Customer "IKUYO"
        $customer = Customer::firstOrCreate(
            ['code' => 'IKUYO'],
            ['name' => 'IKUYO', 'status' => 'active', 'notes' => 'OEM Customer - Process & Product Change Agreement']
        );

        $defaultUser = User::find($userId) ?? User::first() ?? User::factory()->create();

        $importedCount = 0;
        $updatedCount = 0;
        $records = [];

        // Parse rows starting from row 8
        foreach ($sheetXml->sheetData->row as $row) {
            $rowNum = (int) $row['r'];
            if ($rowNum < 8) {
                continue;
            }

            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $col = preg_replace('/[0-9]/', '', $ref);
                $type = (string) $c['t'];
                $val = (string) $c->v;

                if ($type === 's' && $val !== '' && isset($sharedStrings[(int) $val])) {
                    $val = $sharedStrings[(int) $val];
                }

                $cells[$col] = trim($val);
            }

            $partNo = $cells['B'] ?? '';
            $partName = $cells['C'] ?? '';
            $contents = $cells['H'] ?? '';

            if (empty($partNo) && empty($contents)) {
                continue;
            }

            $infoDateStr = $cells['D'] ?? '';
            $docRev = $cells['E'] ?? '';
            $trainingDateStr = $cells['F'] ?? '';
            $chgDateStr = $cells['G'] ?? '';
            $before = $cells['L'] ?? '';
            $after = $cells['P'] ?? '';
            $tempStart = $cells['T'] ?? '';
            $tempEnd = $cells['U'] ?? '';
            $permanent = strtoupper($cells['V'] ?? '');
            $infoToCust = strtoupper($cells['W'] ?? '');
            $appNeed = strtoupper($cells['X'] ?? '');
            $appNoNeed = strtoupper($cells['Y'] ?? '');
            $remark = $cells['Z'] ?? '';

            // Clean part number & name
            $cleanPartNo = trim($partNo, " #.\t\n\r\0\x0B");
            if (empty($cleanPartNo)) {
                $cleanPartNo = 'ECN-ITEM-' . $rowNum;
            }

            // Find or create Part
            $part = Part::firstOrCreate(
                ['part_number' => $cleanPartNo],
                [
                    'name' => $partName ?: 'Automotive Part ' . $cleanPartNo,
                    'customer_id' => $customer->id,
                    'customer_part_number' => $partNo,
                    'status' => 'active',
                    'revision' => 'A.1',
                    'owner_id' => $defaultUser->id,
                ]
            );

            // Parse Dates
            $infoDate = $this->parseExcelDate($infoDateStr);
            $trainingDate = $this->parseExcelDate($trainingDateStr);
            $effectiveDate = $this->parseExcelDate($chgDateStr);
            $tempStartDate = $this->parseExcelDate($tempStart);
            $tempEndDate = $this->parseExcelDate($tempEnd);

            // Determine Change Nature (Permanent vs. Temporary)
            $isPermanent = ($permanent === 'P' || (empty($tempStart) && empty($tempEnd)) || $tempStart === '-');
            $changeNature = $isPermanent ? 'permanent' : 'temporary';

            $tempLotQty = null;
            if (!$isPermanent) {
                if (stripos($tempEnd, 'QTY') !== false || stripos($tempEnd, 'PCS') !== false || stripos($tempEnd, 'TBA') !== false) {
                    $tempLotQty = $tempEnd;
                } elseif (stripos($tempStart, 'QTY') !== false || stripos($tempStart, 'PCS') !== false) {
                    $tempLotQty = $tempStart;
                }
            }

            $customerApprovalRequired = ($appNeed === 'NEED' || $appNeed === 'YES' || $appNeed === 'P');
            $customerApproved = ($appNeed === 'YES' || $appNeed === 'APPROVED' || ($appNoNeed === 'NO NEED' && $appNeed === '-'));
            $customerNotified = ($infoToCust === 'P' || $infoToCust === 'YES');

            // Determine 4M Category
            $contentsLower = strtolower($contents);
            if (str_contains($contentsLower, 'mould') || str_contains($contentsLower, 'mold') || str_contains($contentsLower, 'ejector') || str_contains($contentsLower, 'engrave') || str_contains($contentsLower, 'tooling')) {
                $category4m = 'machine';
            } elseif (str_contains($contentsLower, 'weld point') || str_contains($contentsLower, 'location') || str_contains($contentsLower, 'process') || str_contains($contentsLower, 'spray') || str_contains($contentsLower, 'packing')) {
                $category4m = 'method';
            } else {
                $category4m = 'material';
            }

            $crNumber = sprintf('ECR-%s-%04d', date('Y'), $rowNum);
            $title = $contents ?: "Engineering Change on {$cleanPartNo}";

            // Create or update ChangeRequest
            $cr = ChangeRequest::updateOrCreate(
                [
                    'affected_entity_type' => Part::class,
                    'affected_entity_id' => $part->id,
                    'title' => $title,
                ],
                [
                    'cr_number' => $crNumber,
                    'category_4m' => $category4m,
                    'customer_id' => $customer->id,
                    'customer_eo_number' => $docRev ?: null,
                    'description' => "ECN Logbook Entry: {$contents}",
                    'before_condition' => $before ?: null,
                    'after_condition' => $after ?: null,
                    'change_type' => 'process_change',
                    'change_nature' => $changeNature,
                    'temp_start_date' => $tempStartDate,
                    'temp_end_date' => $tempEndDate,
                    'temp_lot_quantity' => $tempLotQty,
                    'information_date' => $infoDate,
                    'training_date' => $trainingDate,
                    'effective_date' => $effectiveDate,
                    'customer_notified' => $customerNotified,
                    'customer_approval_required' => $customerApprovalRequired,
                    'customer_approved' => $customerApproved,
                    'document_revision' => $docRev ?: null,
                    'priority' => 'medium',
                    'status' => 'approved',
                    'resolution' => $remark ?: 'Implemented per ECN Logbook',
                    'remarks' => $remark ?: null,
                    'initiator_id' => $defaultUser->id,
                ]
            );

            // Trigger APQP impact propagation
            if ($cr->wasRecentlyCreated) {
                $importedCount++;
                $impacts = $this->workflowEngine->propagateImpact('Part', $part->id);
                foreach ($impacts as $impact) {
                    $cr->impacts()->firstOrCreate([
                        'entity_type' => $impact['entity_type'],
                        'entity_id' => $impact['entity_id'],
                    ], [
                        'impact_description' => "Impacted {$impact['entity_type']}: {$impact['name']} ({$impact['details']})",
                        'status' => 'pending',
                    ]);
                }
            } else {
                $updatedCount++;
            }

            $records[] = $cr;
        }

        $this->auditService->log(
            'imported', 
            'ChangeRequest', 
            0, 
            null, 
            "Imported {$importedCount} ECN records from {$filePath}"
        );

        return [
            'imported' => $importedCount,
            'updated' => $updatedCount,
            'total' => count($records),
        ];
    }

    /**
     * Parse date from Excel serial or common text format
     */
    protected function parseExcelDate(?string $value): ?Carbon
    {
        if (empty($value) || $value === '-' || $value === '---' || $value === 'TBA') {
            return null;
        }

        // Numeric Excel timestamp (e.g. 44161, 45348)
        if (is_numeric($value) && (int)$value > 30000 && (int)$value < 60000) {
            $days = (int)$value;
            // Excel epoch starts 1899-12-30
            return Carbon::create(1899, 12, 30)->addDays($days);
        }

        try {
            return Carbon::parse($value);
        } catch (Exception $e) {
            return null;
        }
    }
}
