<?php
/**
 * Document Validator Interface
 * 
 * Hexagonal Architecture: Port/Interface for document validation
 * Each country/jurisdiction implements this interface
 * 
 * @package Simple_Donation_System
 * @subpackage Validators
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Interface for document validation
 * 
 * This interface defines the contract for validating official identification
 * documents across different countries/jurisdictions.
 */
interface DocumentValidatorInterface {
    
    /**
     * Validate an official identification document
     * 
     * @param string $document The document number to validate
     * @param string $country Optional country code (ISO 3166-1 alpha-2)
     * @return array Array with 'valid' (bool) and 'message' (string)
     */
    public function validate(string $document, string $country = ''): array;
    
    /**
     * Get supported country codes
     * 
     * @return array Array of ISO 3166-1 alpha-2 country codes
     */
    public function getSupportedCountries(): array;
    
    /**
     * Get document type name for this validator
     * 
     * @return string Human-readable document type name (e.g., "DNI/NIF", "ID Card")
     */
    public function getDocumentTypeName(): string;
    
    /**
     * Get placeholder/example for this document type
     * 
     * @return string Example format (e.g., "12345678A", "AB123456")
     */
    public function getPlaceholder(): string;
}
