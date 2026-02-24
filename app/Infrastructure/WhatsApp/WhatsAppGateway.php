<?php

namespace App\Infrastructure\WhatsApp;

interface WhatsAppGateway
{
    public function sendTemplate(string $to, string $template, array $params = []): array;

    public function sendText(string $to, string $message): array;

    public function parseWebhook(array $payload): array;
}
