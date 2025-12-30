<?php
/**
 * SplitBill Class
 * Dutch Treat Calculator with WhatsApp integration
 */

require_once __DIR__ . '/../config/app.php';

class SplitBill {
    
    /**
     * Calculate equal split
     */
    public static function calculateEqual(float $total, int $numberOfPeople): array {
        if ($numberOfPeople <= 0) {
            return ['error' => 'Number of people must be at least 1'];
        }
        
        $perPerson = $total / $numberOfPeople;
        $perPersonRounded = ceil($perPerson / 100) * 100; // Round up to nearest 100
        
        return [
            'total' => $total,
            'total_formatted' => formatRupiah($total),
            'number_of_people' => $numberOfPeople,
            'per_person' => $perPerson,
            'per_person_formatted' => formatRupiah($perPerson),
            'per_person_rounded' => $perPersonRounded,
            'per_person_rounded_formatted' => formatRupiah($perPersonRounded),
            'difference' => ($perPersonRounded * $numberOfPeople) - $total,
            'difference_formatted' => formatRupiah(($perPersonRounded * $numberOfPeople) - $total)
        ];
    }
    
    /**
     * Calculate with tax and service charge
     */
    public static function calculateWithTax(float $subtotal, int $numberOfPeople, float $taxPercent = 10, float $servicePercent = 5): array {
        if ($numberOfPeople <= 0) {
            return ['error' => 'Number of people must be at least 1'];
        }
        
        $tax = $subtotal * ($taxPercent / 100);
        $service = $subtotal * ($servicePercent / 100);
        $total = $subtotal + $tax + $service;
        
        $perPerson = $total / $numberOfPeople;
        $perPersonRounded = ceil($perPerson / 100) * 100;
        
        return [
            'subtotal' => $subtotal,
            'subtotal_formatted' => formatRupiah($subtotal),
            'tax_percent' => $taxPercent,
            'tax_amount' => $tax,
            'tax_formatted' => formatRupiah($tax),
            'service_percent' => $servicePercent,
            'service_amount' => $service,
            'service_formatted' => formatRupiah($service),
            'total' => $total,
            'total_formatted' => formatRupiah($total),
            'number_of_people' => $numberOfPeople,
            'per_person' => $perPerson,
            'per_person_formatted' => formatRupiah($perPerson),
            'per_person_rounded' => $perPersonRounded,
            'per_person_rounded_formatted' => formatRupiah($perPersonRounded)
        ];
    }
    
    /**
     * Calculate unequal split (custom amounts per person)
     */
    public static function calculateUnequal(float $total, array $shares): array {
        $numberOfPeople = count($shares);
        $totalShares = array_sum($shares);
        
        $result = [
            'total' => $total,
            'total_formatted' => formatRupiah($total),
            'number_of_people' => $numberOfPeople,
            'shares' => []
        ];
        
        foreach ($shares as $name => $share) {
            $amount = ($share / $totalShares) * $total;
            $result['shares'][$name] = [
                'share' => $share,
                'amount' => $amount,
                'amount_formatted' => formatRupiah($amount)
            ];
        }
        
        return $result;
    }
    
    /**
     * Generate WhatsApp reminder link
     */
    public static function generateWhatsAppLink(?string $phoneNumber, float $amount, string $context = ''): string {
        $message = self::generateReminderMessage($amount, $context);
        $encodedMessage = urlencode($message);
        
        if ($phoneNumber) {
            // Clean phone number (remove spaces, dashes, etc.)
            $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
            
            // Convert Indonesian format (08xxx) to international (628xxx)
            if (substr($phoneNumber, 0, 1) === '0') {
                $phoneNumber = '62' . substr($phoneNumber, 1);
            }
            
            return "https://wa.me/{$phoneNumber}?text={$encodedMessage}";
        }
        
        // Generic WhatsApp link (opens WhatsApp with pre-filled message)
        return "https://wa.me/?text={$encodedMessage}";
    }
    
    /**
     * Generate reminder message
     */
    public static function generateReminderMessage(float $amount, string $context = ''): string {
        $amountFormatted = formatRupiah($amount);
        
        $messages = [
            "Hai! 👋 Jangan lupa ya patungannya {$amountFormatted}",
            "Bro/Sis, patungan {$amountFormatted} ya! 🙏",
            "Reminder: utang patungan {$amountFormatted} 😊",
            "Halo! Tinggal {$amountFormatted} nih buat patungan kemarin~"
        ];
        
        $message = $messages[array_rand($messages)];
        
        if ($context) {
            $message .= " ({$context})";
        }
        
        $message .= "\n\n_Sent from AnakKos App_ 📱";
        
        return $message;
    }
    
    /**
     * Generate bulk WhatsApp links for multiple people
     */
    public static function generateBulkLinks(array $people, float $amountPerPerson, string $context = ''): array {
        $links = [];
        
        foreach ($people as $name => $phoneNumber) {
            $links[$name] = [
                'phone' => $phoneNumber,
                'amount' => $amountPerPerson,
                'amount_formatted' => formatRupiah($amountPerPerson),
                'whatsapp_link' => self::generateWhatsAppLink($phoneNumber, $amountPerPerson, $context)
            ];
        }
        
        return $links;
    }
    
    /**
     * Generate copy-paste message for group chat
     */
    public static function generateGroupMessage(float $total, int $numberOfPeople, float $perPerson, string $context = ''): string {
        $totalFormatted = formatRupiah($total);
        $perPersonFormatted = formatRupiah($perPerson);
        
        $message = "🧾 *PATUNGAN*\n\n";
        
        if ($context) {
            $message .= "📍 {$context}\n\n";
        }
        
        $message .= "Total: {$totalFormatted}\n";
        $message .= "Dibagi: {$numberOfPeople} orang\n";
        $message .= "━━━━━━━━━━━━━━━\n";
        $message .= "💰 *Per orang: {$perPersonFormatted}*\n";
        $message .= "━━━━━━━━━━━━━━━\n\n";
        $message .= "Transfer ke:\n";
        $message .= "[Nama Bank - No Rekening]\n\n";
        $message .= "_Tolong transfer ya, makasih! 🙏_";
        
        return $message;
    }
}
