<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RecordExternalJournalEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MpesaWebhookController extends Controller
{
    /**
     * Safaricom Daraja C2B Confirmation Endpoint.
     * Routes incoming Paybill collections to the right entity via BillRefNumber prefix.
     */
    public function confirmation(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'TransID' => ['required', 'string', 'max:50'],
            'TransAmount' => ['required', 'numeric', 'min:1'],
            'BillRefNumber' => ['required', 'string', 'max:60'],
            'MSISDN' => ['nullable', 'string', 'max:30'],
            'FirstName' => ['nullable', 'string', 'max:60'],
        ]);

        [$entityCode, $creditAccount, $sourceModule] = $this->resolveRouting($payload['BillRefNumber']);

        $payer = trim(($payload['FirstName'] ?? 'Member') . ' ' . ($payload['MSISDN'] ?? ''));

        RecordExternalJournalEntry::dispatch(
            entityCode: $entityCode,
            referenceNumber: 'MPESA-' . strtoupper($payload['TransID']),
            description: "M-Pesa C2B ({$payload['BillRefNumber']}) from {$payer}",
            entryDate: now()->toDateString(),
            lines: [
                ['account_code' => '1000', 'debit' => (float) $payload['TransAmount']],
                ['account_code' => $creditAccount, 'credit' => (float) $payload['TransAmount']],
            ],
            sourceModule: $sourceModule
        );

        // Safaricom Daraja expects ResultCode 0 acknowledgement
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted',
        ]);
    }

    /**
     * Route BillRefNumber prefixes (e.g. SACCO-001, SCH-102, MTN-55) to Entity + COA.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    /*private function resolveRouting(string $billRef): array
    {
        $prefix = strtoupper(strtok($billRef, '-_ ') ?: '');

        return match ($prefix) {
            'SACCO' => ['SACCO', '2000', 'sacco'],
            'SCH', 'SCHOOL' => ['SCHOOL', '4000', 'school'],
            'INST', 'TVET' => ['INSTITUTE', '4000', 'school'],
            'MTN', 'PRAYER' => ['PRAYER_MTN', '4100', 'operations'],
            'PROP', 'RENT' => ['PROPERTY', '4200', 'operations'],
            'MEDIA', 'AD' => ['MEDIA', '4200', 'operations'],
            default => ['CHURCH', '4100', 'operations'],
        };
    }*/

    private function resolveRouting(string $billRef): array
    {
        $prefix = strtoupper(strtok($billRef, '-_ ') ?: '');

        $rule = \App\Models\PaymentRoutingRule::with(['entity', 'creditAccount'])
            ->where('prefix', $prefix)
            ->where('is_active', true)
            ->first();

        if ($rule) {
            return [
                $rule->entity->code,
                $rule->creditAccount->account_code,
                $rule->source_module,
            ];
        }

        return match ($prefix) {
            'SACCO' => ['SACCO', '2000', 'sacco'],
            'SCH', 'SCHOOL' => ['SCHOOL', '4000', 'school'],
            'INST', 'TVET' => ['INSTITUTE', '4000', 'school'],
            'MTN', 'PRAYER' => ['PRAYER_MTN', '4100', 'prayer_mtn'],
            'PROP', 'RENT' => ['PROPERTY', '4200', 'property'],
            'MEDIA', 'AD' => ['MEDIA', '4200', 'media'],
            default => ['CHURCH', '4100', 'church'],
        };
    }

}
