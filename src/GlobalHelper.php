<?php

/**
 * Test Case: Simple Global Namespace Class
 *
 * When moved to a namespace (e.g., App\Helpers):
 * - DateTime should become \DateTime
 * - References from other files to GlobalHelper should be updated
 */
class GlobalHelper
{
    public function formatDate(DateTime $date, string $format = 'Y-m-d'): string
    {
        return $date->format($format);
    }

    public function formatMoney(float $amount, string $currency = 'USD'): string
    {
        return sprintf('%s %.2f', $currency, $amount);
    }

    public function generateId(): string
    {
        return uniqid('id_', true);
    }

    public function getCurrentTimestamp(): DateTime
    {
        return new DateTime();
    }

    public function parseDate(string $dateString): DateTime
    {
        try {
            return new DateTime($dateString);
        } catch (Exception $e) {
            throw new InvalidArgumentException('Invalid date format: ' . $dateString);
        }
    }
}
