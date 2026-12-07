<?php

namespace App\Contracts;

/**
 * Sends a text message. The driver is picked in config/services.php (sms.driver):
 * "log" writes to the log (local), a real gateway can be added as another class.
 */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
