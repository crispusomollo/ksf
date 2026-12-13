<?php

namespace App\Services\Media;

use App\Jobs\RecordExternalJournalEntry;
use App\Models\Entity;
use App\Models\Media\Campaign;
use App\Models\Media\CampaignPayment;
use App\Models\Media\RateCard;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MediaAdService
{
    public function scheduleCampaign(array $data): Campaign
    {
        $rateCard = RateCard::where('is_active', true)->findOrFail($data['rate_card_id']);
        $quantity = max(1, (int) $data['quantity']);
        $totalAmount = (float) $rateCard->unit_rate * $quantity;

        $nextSeq = (Campaign::max('id') ?? 0) + 1;
        $campaignNumber = sprintf('MEDIA-%s-%04d', date('Y'), $nextSeq);

        $campaign = Campaign::create([
            'rate_card_id' => $rateCard->id,
            'campaign_number' => $campaignNumber,
            'client_name' => $data['client_name'],
            'client_phone' => $data['client_phone'] ?? null,
            'source_entity_code' => $data['source_entity_code'] ?? null,
            'quantity' => $quantity,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'total_amount' => $totalAmount,
            'amount_paid' => 0,
            'status' => 'scheduled',
        ]);

        $entityId = Entity::where('code', 'MEDIA')->value('id');
        AuditService::log('media.campaign_scheduled', $entityId, Campaign::class, $campaign->id, [
            'campaign_number' => $campaignNumber,
            'rate_card' => $rateCard->code,
            'client' => $campaign->client_name,
            'quantity' => $quantity,
            'total_amount' => $totalAmount,
        ]);

        return $campaign;
    }

    public function recordPayment(array $data): CampaignPayment
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::connection('media_pgsql')->transaction(function () use ($data, $amount) {
            $campaign = Campaign::lockForUpdate()->with('rateCard')->findOrFail($data['campaign_id']);

            $payment = CampaignPayment::create([
                'campaign_id' => $campaign->id,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'paid_date' => $data['paid_date'],
                'synced_to_core' => true,
            ]);

            $campaign->amount_paid = (float) $campaign->amount_paid + $amount;
            if ((float) $campaign->amount_paid >= (float) $campaign->total_amount && $campaign->status === 'scheduled') {
                $campaign->status = 'airing';
            }
            $campaign->save();

            $entityId = Entity::where('code', 'MEDIA')->value('id');
            AuditService::log('media.payment_recorded', $entityId, CampaignPayment::class, $payment->id, [
                'reference_number' => $payment->reference_number,
                'campaign_number' => $campaign->campaign_number,
                'client' => $campaign->client_name,
                'amount' => $amount,
                'method' => $payment->payment_method,
            ]);

            $debitAccount = in_array($payment->payment_method, ['bank_transfer', 'cheque'], true) ? '1010' : '1000';

            RecordExternalJournalEntry::dispatch(
                entityCode: 'MEDIA',
                referenceNumber: $payment->reference_number,
                description: sprintf(
                    '[%s] Media Campaign %s - %s (%s)',
                    $campaign->rateCard->code,
                    $campaign->campaign_number,
                    $campaign->client_name,
                    strtoupper($payment->payment_method)
                ),
                entryDate: $payment->paid_date->toDateString(),
                lines: [
                    ['account_code' => $debitAccount, 'debit' => $amount],
                    ['account_code' => '4200', 'credit' => $amount],
                ],
                sourceModule: 'media'
            );

            return $payment;
        });
    }
}

