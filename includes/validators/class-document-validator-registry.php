<?php
/**
 * Document Validator Registry
 * 
 * Factory/Registry pattern for managing document validators.
 * Determines which validator to use based on country/jurisdiction.
 * 
 * @package Simple_Donation_System
 * @subpackage Validators
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class DocumentValidatorRegistry {
    
    /**
     * @var array Cache of registered validators
     */
    private static $validators = array();
    
    /**
     * @var DocumentValidatorInterface Fallback validator
     */
    private static $fallback_validator = null;
    
    /**
     * Initialize registry with available validators
     */
    public static function init() {
        if (!empty(self::$validators)) {
            return; // Already initialized
        }
        
        // Register Spanish validator
        self::register('ES', new SpanishDocumentValidator());
        
        // Initialize fallback validator
        self::$fallback_validator = new GenericDocumentValidator();
    }
    
    /**
     * Register a validator for a country
     * 
     * @param string $country_code ISO 3166-1 alpha-2 country code
     * @param DocumentValidatorInterface $validator
     */
    public static function register(string $country_code, DocumentValidatorInterface $validator) {
        self::$validators[strtoupper($country_code)] = $validator;
    }
    
    /**
     * Get validator for a specific country
     * 
     * @param string $country_code ISO 3166-1 alpha-2 country code
     * @return DocumentValidatorInterface
     */
    public static function getValidator(string $country_code): DocumentValidatorInterface {
        self::init(); // Ensure initialized
        
        $country_code = strtoupper($country_code);
        
        // Check if we have a specific validator for this country
        if (isset(self::$validators[$country_code])) {
            return self::$validators[$country_code];
        }
        
        // Check if any validator supports this country
        foreach (self::$validators as $validator) {
            $supported = $validator->getSupportedCountries();
            if (in_array($country_code, $supported)) {
                return $validator;
            }
        }
        
        // Fallback to generic validator
        return self::$fallback_validator;
    }
    
    /**
     * Get validator based on plugin's operating country setting
     * 
     * @return DocumentValidatorInterface
     */
    public static function getValidatorForOperatingCountry(): DocumentValidatorInterface {
        $operating_country = get_option('simple_donation_operating_country', 'ES');
        return self::getValidator($operating_country);
    }
    
    /**
     * Get all registered validators
     * 
     * @return array
     */
    public static function getAllValidators(): array {
        self::init();
        return self::$validators;
    }
    
    /**
     * Check if a country has a specific validator
     * 
     * @param string $country_code
     * @return bool
     */
    public static function hasSpecificValidator(string $country_code): bool {
        self::init();
        $country_code = strtoupper($country_code);
        
        if (isset(self::$validators[$country_code])) {
            return true;
        }
        
        foreach (self::$validators as $validator) {
            if (in_array($country_code, $validator->getSupportedCountries())) {
                return true;
            }
        }
        
        return false;
    }
}
