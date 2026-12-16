<?php

namespace App\Services;

/**
 * Facade kompatibilitas untuk seluruh modul yang memanggil GoWAClient::sendText().
 * Kini seluruh pengiriman WhatsApp dialihkan otomatis ke device yang terhubung
 * di WhatsApp Gateway bawaan SuperNOC (WhatsappGatewayService).
 */
class GoWAClient
{
    public static function sendText(string $to, string $message, ?string $sessionId = null): bool
    {
        return WhatsappGatewayService::sendText($to, $message, $sessionId);
    }
}
