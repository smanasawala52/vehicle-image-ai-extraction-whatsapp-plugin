<?php
namespace PAD\REST;

use PAD\Utils\Logger;

class WhatsAppSession
{
    public static function group_incoming(array $payload): string
    {
        // Simple time-window session grouping placeholder
        $phone = $payload['from'] ?? '';
        $session_id = $phone . '-' . gmdate('YmdHi');
        Logger::log('whatsapp_session_group', ['phone' => $phone, 'session_id' => $session_id]);
        return $session_id;
    }
}
