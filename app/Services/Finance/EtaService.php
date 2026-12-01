<?php

namespace App\Services\Finance;

use App\Contracts\EtaClient;
use App\Enums\DocumentType;
use App\Enums\EtaStatus;
use App\Enums\InvoiceStatus;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Exceptions\Integration\IntegrationException;
use App\Models\Currency;
use App\Models\CustomerInvoice;
use App\Models\EtaSubmission;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EtaService
{
    public function __construct(
        protected EtaClient $client,
        protected ClockService $clock,
        protected MoneyService $money,
    ) {}

    /**
     * Build the ETA submission envelope from the invoice and its tax
     * snapshots. The payload is stored with the submission for auditing.
     *
     * @return array{documents: array<int, array<string, mixed>>}
     */
    public function buildPayload(CustomerInvoice $invoice): array
    {
        $lines = $invoice->lines()->get();

        return [
            'documents' => [[
                'uuid' => $invoice->public_id,
                'code' => $invoice->document_number,
                'document_type' => $invoice->document_type === DocumentType::CreditNote ? 'CREDIT_NOTE' : 'INVOICE',
                'issue_date' => $invoice->issue_date?->toDateString(),
                'currency' => Currency::query()->whereKey($invoice->currency_id)->value('code'),
                'issuer' => ['name' => $invoice->customer?->name, 'tax_id' => $invoice->customer?->tax_registration_number],
                'total' => $this->money->round($invoice->total),
                'tax_total' => $this->money->round($invoice->tax_total),
                'lines' => $lines->map(fn ($line): array => [
                    'description' => $line->description,
                    'quantity' => $this->money->round($line->quantity, 6),
                    'unit_price' => $this->money->round($line->unit_price),
                    'tax_percent' => $this->money->round($line->tax_percent, 6),
                    'tax_amount' => $this->money->round($line->tax_amount),
                    'tax_code' => $line->tax_code,
                    'total' => $this->money->round($line->line_total),
                ])->all(),
            ]],
        ];
    }

    /**
     * Submit an issued invoice and persist every attempt in eta_submissions.
     */
    public function submit(CustomerInvoice $invoice): EtaSubmission
    {
        $this->assertSubmittable($invoice);

        $payload = $this->buildPayload($invoice);
        $attempt = ((int) $invoice->etaSubmissions()->max('attempt_number')) + 1;

        try {
            $response = $this->client->submit($payload);
        } catch (IntegrationException $exception) {
            return $this->persistFailure($invoice, $payload, $attempt, $exception);
        }

        $success = (bool) ($response['success'] ?? false);
        $status = $success ? EtaStatus::Submitted : EtaStatus::Rejected;
        $uuid = $response['submission_uuid'] ?? null;
        $uuid = is_string($uuid) && Str::isUuid($uuid) ? $uuid : null;
        $reference = $response['reference'] ?? null;

        return DB::transaction(function () use ($invoice, $payload, $response, $attempt, $status, $success, $uuid, $reference): EtaSubmission {
            $submission = $this->persist([
                'tenant_id' => $invoice->tenant_id,
                'customer_invoice_id' => $invoice->id,
                'document_type' => $invoice->document_type === DocumentType::CreditNote ? 'CREDIT_NOTE' : 'INVOICE',
                'attempt_number' => $attempt,
                'request_payload' => $payload,
                'response_payload' => $response,
                'http_status' => $response['http_status'] ?? 200,
                'status' => $status,
                'eta_uuid' => $uuid,
                'eta_reference' => is_string($reference) ? $reference : null,
                'error_code' => $success ? null : ($response['error_code'] ?? 'REJECTED'),
                'error_message' => $success ? null : ($response['error_message'] ?? null),
            ]);

            $invoice->update([
                'eta_status' => $status,
                'eta_uuid' => $uuid,
                'eta_reference' => is_string($reference) ? $reference : null,
                'eta_submitted_at' => $this->clock->now(),
            ]);

            return $submission;
        });
    }

    /**
     * Retry a failed, rejected or invalid submission with a new attempt row.
     */
    public function retry(EtaSubmission $submission): EtaSubmission
    {
        if (! in_array($submission->status, [EtaStatus::Failed, EtaStatus::Rejected, EtaStatus::Invalid], true)) {
            throw new ValidationFailedException('Only a failed submission can be retried.');
        }

        /** @var CustomerInvoice $invoice */
        $invoice = $submission->invoice()->firstOrFail();

        return $this->submit($invoice);
    }

    /**
     * Refresh the ETA status of a previously submitted document.
     */
    public function syncStatus(EtaSubmission $submission): EtaSubmission
    {
        if ($submission->eta_uuid === null) {
            throw new ValidationFailedException('Cannot synchronise a submission without an ETA UUID.');
        }

        $remoteStatus = $this->client->status($submission->eta_uuid);
        $status = EtaStatus::tryFrom(Str::upper($remoteStatus)) ?? EtaStatus::Pending;

        return DB::transaction(function () use ($submission, $status): EtaSubmission {
            $submission->status = $status;
            $submission->save();

            /** @var CustomerInvoice $invoice */
            $invoice = $submission->invoice()->firstOrFail();
            $invoice->eta_status = $status;

            if ($status === EtaStatus::Accepted) {
                $invoice->eta_accepted_at = $this->clock->now();
            }

            $invoice->save();

            return $submission->refresh();
        });
    }

    private function assertSubmittable(CustomerInvoice $invoice): void
    {
        if (in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Void], true)) {
            throw new ValidationFailedException('Only an issued invoice can be submitted to the ETA.');
        }

        if (in_array($invoice->eta_status, [EtaStatus::Submitted, EtaStatus::Pending, EtaStatus::Accepted], true)) {
            throw new DuplicateOperationException('This invoice already has an active ETA submission.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function persistFailure(
        CustomerInvoice $invoice,
        array $payload,
        int $attempt,
        IntegrationException $exception,
    ): EtaSubmission {
        return DB::transaction(function () use ($invoice, $payload, $attempt, $exception): EtaSubmission {
            $submission = $this->persist([
                'tenant_id' => $invoice->tenant_id,
                'customer_invoice_id' => $invoice->id,
                'document_type' => $invoice->document_type === DocumentType::CreditNote ? 'CREDIT_NOTE' : 'INVOICE',
                'attempt_number' => $attempt,
                'request_payload' => $payload,
                'response_payload' => $exception->payload,
                'http_status' => isset($exception->payload['http_status']) ? (int) $exception->payload['http_status'] : null,
                'status' => EtaStatus::Failed,
                'eta_uuid' => null,
                'eta_reference' => null,
                'error_code' => $exception->code,
                'error_message' => $exception->getMessage(),
            ]);

            $invoice->update(['eta_status' => EtaStatus::Failed]);

            return $submission;
        });
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function persist(array $values): EtaSubmission
    {
        // eta_submissions only stores created_at, so skip Eloquent timestamps.
        $values['submitted_at'] ??= $this->clock->now();
        $values['created_at'] = $this->clock->now();

        // Query builder does not apply Eloquent's json cast.
        foreach (['request_payload', 'response_payload'] as $key) {
            if (isset($values[$key]) && is_array($values[$key])) {
                $values[$key] = json_encode($values[$key], JSON_UNESCAPED_UNICODE);
            }
        }

        $submissionId = DB::table('eta_submissions')->insertGetId($values);

        /** @var EtaSubmission $submission */
        $submission = EtaSubmission::query()->findOrFail($submissionId);

        return $submission;
    }
}
