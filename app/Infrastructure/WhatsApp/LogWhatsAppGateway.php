<?php

namespace App\Infrastructure\WhatsApp;

use Illuminate\Support\Facades\Log;

class LogWhatsAppGateway implements WhatsAppGateway
{
    public function sendTemplate(string $to, string $template, array $params = []): array
    {
        Log::info('whatsapp.template', [
            'to' => $to,
            'template' => $template,
            'params' => $params,
        ]);

        return ['status' => 'queued'];
    }

    public function sendText(string $to, string $message): array
    {
        Log::info('whatsapp.text', [
            'to' => $to,
            'message' => $message,
        ]);

        return ['status' => 'queued'];
    }

    public function parseWebhook(array $payload): array
    {
        return [
            'messages' => $payload['messages'] ?? [],
        ];
    }
}
