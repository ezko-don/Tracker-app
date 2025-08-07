<?php

namespace App\Http\Controllers;

use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class EmailWebhookController extends Controller
{
    public function __construct(
        private EmailService $emailService
    ) {}

    /**
     * Handle Mailgun webhook for inbound emails.
     */
    public function mailgun(Request $request): Response
    {
        // Verify Mailgun signature
        if (!$this->verifyMailgunSignature($request)) {
            Log::warning('Invalid Mailgun signature', ['ip' => $request->ip()]);
            return response('Unauthorized', 401);
        }

        try {
            $emailData = $this->parseMailgunWebhook($request);
            
            if ($emailData) {
                $ticket = $this->emailService->parseIncomingEmail($emailData);
                
                Log::info('Email processed successfully', [
                    'ticket_id' => $ticket?->id,
                    'sender' => $emailData['from'],
                    'subject' => $emailData['subject'],
                ]);
            }

            return response('OK', 200);
        } catch (\Exception $e) {
            Log::error('Failed to process inbound email', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response('Error processing email', 500);
        }
    }

    /**
     * Handle AWS SES webhook for inbound emails.
     */
    public function ses(Request $request): Response
    {
        try {
            $emailData = $this->parseSesWebhook($request);
            
            if ($emailData) {
                $ticket = $this->emailService->parseIncomingEmail($emailData);
                
                Log::info('SES email processed successfully', [
                    'ticket_id' => $ticket?->id,
                    'sender' => $emailData['from'],
                    'subject' => $emailData['subject'],
                ]);
            }

            return response('OK', 200);
        } catch (\Exception $e) {
            Log::error('Failed to process SES inbound email', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response('Error processing email', 500);
        }
    }

    /**
     * Verify Mailgun webhook signature.
     */
    private function verifyMailgunSignature(Request $request): bool
    {
        $signingKey = config('services.mailgun.webhook_signing_key');
        
        if (!$signingKey) {
            return true; // Skip verification if no key configured (development)
        }

        $timestamp = $request->input('timestamp');
        $token = $request->input('token');
        $signature = $request->input('signature');

        $expectedSignature = hash_hmac('sha256', $timestamp . $token, $signingKey);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Parse Mailgun webhook data.
     */
    private function parseMailgunWebhook(Request $request): ?array
    {
        $sender = $request->input('sender');
        $subject = $request->input('subject', '');
        $bodyPlain = $request->input('body-plain', '');
        $bodyHtml = $request->input('body-html', '');

        // Skip auto-replies and delivery notifications
        if ($this->isAutoReply($request)) {
            return null;
        }

        return [
            'from' => $sender,
            'subject' => $subject,
            'body' => $bodyPlain ?: strip_tags($bodyHtml),
            'body_html' => $bodyHtml,
            'headers' => [
                'Message-Id' => $request->input('Message-Id'),
                'In-Reply-To' => $request->input('In-Reply-To'),
                'References' => $request->input('References'),
            ],
            'attachments' => $this->parseMailgunAttachments($request),
        ];
    }

    /**
     * Parse AWS SES webhook data.
     */
    private function parseSesWebhook(Request $request): ?array
    {
        $payload = json_decode($request->getContent(), true);
        
        if (!isset($payload['Records'])) {
            return null;
        }

        $record = $payload['Records'][0] ?? null;
        if (!$record || $record['eventSource'] !== 'aws:ses') {
            return null;
        }

        $mail = $record['ses']['mail'] ?? [];
        $commonHeaders = $mail['commonHeaders'] ?? [];

        return [
            'from' => $commonHeaders['from'][0] ?? '',
            'subject' => $commonHeaders['subject'] ?? '',
            'body' => $this->extractSesEmailBody($record),
            'body_html' => '',
            'headers' => [
                'Message-Id' => $mail['messageId'] ?? '',
                'In-Reply-To' => $commonHeaders['inReplyTo'] ?? '',
            ],
            'attachments' => [],
        ];
    }

    /**
     * Check if email is an auto-reply.
     */
    private function isAutoReply(Request $request): bool
    {
        $autoReplyIndicators = [
            'Auto-Submitted' => ['auto-replied', 'auto-generated'],
            'X-Autoreply' => ['yes'],
            'X-Autorespond' => ['yes'],
        ];

        foreach ($autoReplyIndicators as $header => $values) {
            $headerValue = $request->input($header);
            if ($headerValue && in_array(strtolower($headerValue), $values)) {
                return true;
            }
        }

        // Check subject for common auto-reply patterns
        $subject = strtolower($request->input('subject', ''));
        $autoReplySubjects = ['out of office', 'automatic reply', 'auto-reply', 'vacation'];
        
        foreach ($autoReplySubjects as $pattern) {
            if (str_contains($subject, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse Mailgun attachments.
     */
    private function parseMailgunAttachments(Request $request): array
    {
        $attachments = [];
        $attachmentCount = (int) $request->input('attachment-count', 0);

        for ($i = 1; $i <= $attachmentCount; $i++) {
            $attachment = $request->file("attachment-{$i}");
            if ($attachment) {
                $attachments[] = $attachment;
            }
        }

        return $attachments;
    }

    /**
     * Extract email body from SES record (simplified).
     */
    private function extractSesEmailBody(array $record): string
    {
        // In a real implementation, you would need to:
        // 1. Download the email from S3 using the messageId
        // 2. Parse the MIME message to extract the body
        // For now, return a placeholder
        return 'Email body extraction from SES not implemented in this demo.';
    }

    /**
     * Test endpoint for webhook verification.
     */
    public function test(): Response
    {
        return response()->json([
            'status' => 'OK',
            'message' => 'Email webhook endpoint is working',
            'timestamp' => now()->toISOString(),
        ]);
    }
}
