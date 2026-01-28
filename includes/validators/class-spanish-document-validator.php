<?php
/**
 * Spanish Document Validator
 * 
 * Validates Spanish official identification documents:
 * - DNI (Documento Nacional de Identidad): 8 digits + 1 letter
 * - NIE (Número de Identidad de Extranjero): X/Y/Z + 7 digits + 1 letter
 * - CIF (Código de Identificación Fiscal): Letter + 7 digits + letter/digit
 * 
 * @package Simple_Donation_System
 * @subpackage Validators
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class SpanishDocumentValidator implements DocumentValidatorInterface {
    
    /**
     * Valid letters for DNI/NIE checksum
     */
    private const VALID_LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';
    
    /**
     * Valid CIF prefixes
     */
    private const CIF_PREFIXES = 'ABCDEFGHJNPQRSUVW';
    
    /**
     * Validate Spanish document
     * 
     * @param string $document Document to validate
     * @param string $country Optional country code (ignored for Spanish validator)
     * @return array Array with 'valid' (bool) and 'message' (string)
     */
    public function validate(string $document, string $country = ''): array {
        $document = strtoupper(trim($document));
        $document = preg_replace('/[\s\-]/', '', $document);
        
        if (empty($document)) {
            return array(
                'valid' => false,
                'message' => __('Document number is required', 'simple-donation-system')
            );
        }
        
        // Try DNI validation
        $dni_result = $this->validateDNI($document);
        if ($dni_result['valid']) {
            return $dni_result;
        }
        
        // Try NIE validation
        $nie_result = $this->validateNIE($document);
        if ($nie_result['valid']) {
            return $nie_result;
        }
        
        // Try CIF validation
        $cif_result = $this->validateCIF($document);
        if ($cif_result['valid']) {
            return $cif_result;
        }
        
        // If none match, return error
        return array(
            'valid' => false,
            'message' => __('Invalid document format. Use format: DNI (12345678A), NIE (X1234567A) or CIF (A1234567B)', 'simple-donation-system')
        );
    }
    
    /**
     * Validate DNI (8 digits + 1 letter)
     * 
     * @param string $document
     * @return array
     */
    private function validateDNI(string $document): array {
        if (!preg_match('/^\d{8}[A-Z]$/', $document)) {
            return array('valid' => false, 'message' => '');
        }
        
        $dni_number = substr($document, 0, 8);
        $dni_letter = substr($document, 8, 1);
        $expected_letter = self::VALID_LETTERS[intval($dni_number) % 23];
        
        if ($dni_letter === $expected_letter) {
            return array('valid' => true, 'message' => '');
        } else {
            return array(
                'valid' => false,
                'message' => __('The DNI letter is incorrect', 'simple-donation-system')
            );
        }
    }
    
    /**
     * Validate NIE (X/Y/Z + 7 digits + 1 letter)
     * 
     * @param string $document
     * @return array
     */
    private function validateNIE(string $document): array {
        if (!preg_match('/^[XYZ]\d{7}[A-Z]$/', $document)) {
            return array('valid' => false, 'message' => '');
        }
        
        $nie_prefix = substr($document, 0, 1);
        $nie_number = substr($document, 1, 7);
        $nie_letter = substr($document, 8, 1);
        
        // Convert X/Y/Z to 0/1/2
        $prefix_number = 0;
        if ($nie_prefix === 'Y') {
            $prefix_number = 1;
        } elseif ($nie_prefix === 'Z') {
            $prefix_number = 2;
        }
        
        $full_number = $prefix_number . $nie_number;
        $expected_letter = self::VALID_LETTERS[intval($full_number) % 23];
        
        if ($nie_letter === $expected_letter) {
            return array('valid' => true, 'message' => '');
        } else {
            return array(
                'valid' => false,
                'message' => __('The NIE letter is incorrect', 'simple-donation-system')
            );
        }
    }
    
    /**
     * Validate CIF (Letter + 7 digits + letter/digit)
     * 
     * @param string $document
     * @return array
     */
    private function validateCIF(string $document): array {
        if (!preg_match('/^[ABCDEFGHJNPQRSUVW]\d{7}[0-9A-Z]$/', $document)) {
            return array('valid' => false, 'message' => '');
        }
        
        // Basic CIF validation (format check only)
        // Full CIF validation with checksum is complex and requires additional logic
        return array('valid' => true, 'message' => '');
    }
    
    /**
     * Get supported country codes
     * 
     * @return array
     */
    public function getSupportedCountries(): array {
        return array('ES');
    }
    
    /**
     * Get document type name
     * 
     * @return string
     */
    public function getDocumentTypeName(): string {
        return __('DNI/NIF/NIE', 'simple-donation-system');
    }
    
    /**
     * Get placeholder
     * 
     * @return string
     */
    public function getPlaceholder(): string {
        return '12345678A';
    }
}
