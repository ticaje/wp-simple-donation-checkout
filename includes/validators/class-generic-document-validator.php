<?php
/**
 * Generic Document Validator
 * 
 * Fallback validator for countries without specific implementation.
 * Performs basic format validation (length, characters) but no checksum validation.
 * 
 * @package Simple_Donation_System
 * @subpackage Validators
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class GenericDocumentValidator implements DocumentValidatorInterface {
    
    /**
     * Minimum document length
     */
    private const MIN_LENGTH = 4;
    
    /**
     * Maximum document length
     */
    private const MAX_LENGTH = 20;
    
    /**
     * Validate document with generic rules
     * 
     * @param string $document Document to validate
     * @param string $country Optional country code
     * @return array Array with 'valid' (bool) and 'message' (string)
     */
    public function validate(string $document, string $country = ''): array {
        $document = trim($document);
        
        if (empty($document)) {
            return array(
                'valid' => false,
                'message' => __('Document number is required', 'simple-donation-system')
            );
        }
        
        // Basic length validation
        $length = strlen($document);
        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            return array(
                'valid' => false,
                'message' => sprintf(
                    __('Document number must be between %d and %d characters', 'simple-donation-system'),
                    self::MIN_LENGTH,
                    self::MAX_LENGTH
                )
            );
        }
        
        // Basic character validation: alphanumeric and common separators
        if (!preg_match('/^[A-Z0-9\s\-\.]+$/i', $document)) {
            return array(
                'valid' => false,
                'message' => __('Document number contains invalid characters. Use only letters, numbers, spaces, hyphens, and dots.', 'simple-donation-system')
            );
        }
        
        // Generic validation passed
        return array('valid' => true, 'message' => '');
    }
    
    /**
     * Get supported country codes
     * 
     * Generic validator supports all countries (fallback)
     * 
     * @return array Empty array means "all countries" as fallback
     */
    public function getSupportedCountries(): array {
        return array(); // Empty = fallback for all countries
    }
    
    /**
     * Get document type name
     * 
     * @return string
     */
    public function getDocumentTypeName(): string {
        return __('Official ID Document', 'simple-donation-system');
    }
    
    /**
     * Get placeholder
     * 
     * @return string
     */
    public function getPlaceholder(): string {
        return __('Enter your ID number', 'simple-donation-system');
    }
}
