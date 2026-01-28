/**
 * Simple Donation System - JavaScript
 * Handles donation form interactions and Stripe payment
 * 
 * @package Simple_Donation_System
 * @since 2.0.0
 */

(function($) {
    'use strict';

    const DonationPage = {
        
        selectedAmount: 50,
        customAmount: 0,
        frequency: 'one-time',
        stripe: null,
        cardElement: null,
        sepaIbanElement: null,
        sepaPaymentMethod: null,
        
        /**
         * Initialize
         */
        init: function() {
            
            // Initialize Stripe
            if (typeof Stripe === 'undefined') {
            } else if (!simpleDonation.stripe_key) {
            } else {
                this.stripe = Stripe(simpleDonation.stripe_key);
                this.setupStripeElements();
            }
            
            this.bindEvents();
            this.updateButtonText();
            
            // Mount Stripe elements after DOM is fully ready
            const self = this;
            setTimeout(() => {
                // Double check elements exist
                if (document.getElementById('card-number-element')) {
                    self.mountStripeElement();
                } else {
                    setTimeout(() => {
                        self.mountStripeElement();
                    }, 1000);
                }
            }, 1000);
        },
        
        /**
         * Mount Stripe Element
         */
        mountStripeElement: function() {
            
            if (!this.cardElement) {
                return;
            }
            
            const cardContainer = document.getElementById('card-element');
            if (!cardContainer) {
                return;
            }
            
            // Check if already mounted by looking for Stripe iframe
            const existingIframe = cardContainer.querySelector('iframe[name^="__privateStripeFrame"]');
            if (existingIframe) {
                return;
            }
            
            try {
                // Clear any existing content (comments, etc.)
                cardContainer.innerHTML = '';
                
                // Mount the element
                this.cardElement.mount('#card-element');
                
                // Handle errors
                this.cardElement.on('change', (event) => {
                    const displayError = document.getElementById('card-errors');
                    if (event.error) {
                        displayError.textContent = event.error.message;
                    } else {
                        displayError.textContent = '';
                    }
                });
            } catch (error) {
            }
        },
        
        /**
         * Mount Stripe SEPA IBAN Element
         */
        mountStripeSepaElement: function() {
            
            if (!this.sepaIbanElement) {
                return;
            }
            
            const sepaContainer = document.getElementById('stripe-sepa-iban-element');
            if (!sepaContainer) {
                return;
            }
            
            // Check if already mounted
            const existingIframe = sepaContainer.querySelector('iframe[name^="__privateStripeFrame"]');
            if (existingIframe) {
                return;
            }
            
            try {
                // Clear any existing content
                sepaContainer.innerHTML = '';
                
                // Mount the element
                this.sepaIbanElement.mount('#stripe-sepa-iban-element');
                
                // Handle errors
                this.sepaIbanElement.on('change', (event) => {
                    const displayError = document.getElementById('stripe-sepa-errors');
                    if (displayError) {
                        if (event.error) {
                            displayError.textContent = event.error.message;
                        } else {
                            displayError.textContent = '';
                        }
                    }
                });
            } catch (error) {
            }
        },
        
        /**
         * Setup Stripe Elements
         */
        setupStripeElements: function() {
            try {
                const elements = this.stripe.elements();
                
                // Create single card element (includes number, expiry, CVC)
                this.cardElement = elements.create('card', {
                    style: {
                        base: {
                            iconColor: '#666EE8',
                            color: '#31325F',
                            fontWeight: '400',
                            fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
                            fontSize: '16px',
                            fontSmoothing: 'antialiased',
                            ':-webkit-autofill': {
                                color: '#fce883',
                            },
                            '::placeholder': {
                                color: '#9CA3AF',
                            },
                        },
                        invalid: {
                            iconColor: '#EF4444',
                            color: '#EF4444',
                        },
                        complete: {
                            iconColor: '#10B981',
                        },
                    },
                    hidePostalCode: true
                });
                
                // Create SEPA IBAN element
                this.sepaIbanElement = elements.create('iban', {
                    style: {
                        base: {
                            color: '#31325F',
                            fontWeight: '400',
                            fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
                            fontSize: '16px',
                            fontSmoothing: 'antialiased',
                            '::placeholder': {
                                color: '#9CA3AF',
                            },
                        },
                        invalid: {
                            color: '#EF4444',
                        },
                    },
                    supportedCountries: ['SEPA'],
                    placeholderCountry: 'ES'
                });
                
            } catch (error) {
            }
        },
        
        
        /**
         * Bind events
         */
        bindEvents: function() {
            // Amount selection
            $('.amount-btn').on('click', this.selectAmount.bind(this));
            $('#custom-amount').on('input', this.selectCustomAmount.bind(this));
            
            // Frequency selection
            $('.frequency-btn').on('click', this.selectFrequency.bind(this));
            
            // Tax deduction checkbox
            $('#tax-deduction').on('change', this.toggleAddressFields.bind(this));
            
            // Payment method selection
            $('input[name="payment_method"]').on('change', this.togglePaymentFields.bind(this));
            
            // Form submission
            $('#donation-form').on('submit', this.submitDonation.bind(this));
            
            // Real-time validation for NIF/DNI
            $('#nif').on('blur', this.validateNIF.bind(this));
            $('#nif').on('input', this.clearNIFError.bind(this));
            
            // Real-time validation for phone
            $('#phone').on('blur', this.validatePhone.bind(this));
            $('#phone').on('input', this.clearPhoneError.bind(this));
            
            // Browser-side validation with custom messages
            $('#nif').on('invalid', this.handleNIFInvalid.bind(this));
            $('#phone').on('invalid', this.handlePhoneInvalid.bind(this));
            
            // Prevent default browser validation messages and use custom ones
            $('#donation-form').on('submit', function(e) {
                const form = e.target;
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Find first invalid field and show custom message
                    const firstInvalid = form.querySelector(':invalid');
                    if (firstInvalid) {
                        if (firstInvalid.id === 'nif') {
                            DonationPage.handleNIFInvalid.call(DonationPage, {target: firstInvalid});
                        } else if (firstInvalid.id === 'phone') {
                            DonationPage.handlePhoneInvalid.call(DonationPage, {target: firstInvalid});
                        }
                        firstInvalid.focus();
                    }
                }
                form.classList.add('was-validated');
            });
            
            // Initialize payment methods availability based on default frequency
            this.updatePaymentMethodsAvailability(this.frequency);
        },
        
        /**
         * Select preset amount
         */
        selectAmount: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const amount = parseFloat($btn.data('amount'));
            
            // Update UI
            $('.amount-btn').removeClass('active');
            $btn.addClass('active');
            $('#custom-amount').val('').removeClass('has-value');
            
            // Update state
            this.selectedAmount = amount;
            this.customAmount = 0;
            
            this.updateButtonText();
        },
        
        /**
         * Select custom amount
         */
        selectCustomAmount: function(e) {
            const amount = parseFloat($(e.currentTarget).val()) || 0;
            
            // Update UI
            $('.amount-btn').removeClass('active');
            
            if (amount > 0) {
                $('#custom-amount').addClass('has-value');
            } else {
                $('#custom-amount').removeClass('has-value');
            }
            
            // Update state
            this.customAmount = amount;
            this.selectedAmount = 0;
            
            this.updateButtonText();
        },
        
        /**
         * Select frequency
         */
        selectFrequency: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const frequency = $btn.data('frequency');
            
            // Update UI
            $('.frequency-btn').removeClass('active');
            $btn.addClass('active');
            
            // Update state
            this.frequency = frequency;
            
            this.updateButtonText();
            
            // Update payment methods availability based on frequency
            this.updatePaymentMethodsAvailability(frequency);
        },
        
        /**
         * Update payment methods availability based on frequency
         * Fetches available methods from server based on frequency
         */
        updatePaymentMethodsAvailability: function(frequency) {
            const self = this;
            const isRecurring = frequency !== 'one-time';
            
            
            // Fetch payment methods from server based on frequency
            $.ajax({
                url: simpleDonation.ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_payment_methods',
                    nonce: simpleDonation.nonce,
                    frequency: frequency
                },
                success: function(response) {
                    if (response.success && response.data) {
                        self.updatePaymentMethodsUI(response.data, isRecurring);
                    }
                },
                error: function() {
                }
            });
        },
        
        /**
         * Update payment methods UI
         */
        updatePaymentMethodsUI: function(availableMethods, isRecurring) {
            const availableIds = availableMethods.map(m => m.id);
            
            
            // Update each payment method card
            $('input[name="payment_method"]').each(function() {
                const $input = $(this);
                const $card = $input.closest('.payment-method-card');
                const paymentMethod = $input.val();
                
                if (availableIds.includes(paymentMethod)) {
                    // Method is available
                    $input.prop('disabled', false);
                    $card.removeClass('payment-disabled');
                    $card.css('opacity', '1');
                } else {
                    // Method not available for this frequency
                    $input.prop('disabled', true);
                    $card.addClass('payment-disabled');
                    $card.css('opacity', '0.5');
                    
                    // If this was selected, deselect it
                    if ($input.is(':checked')) {
                        $input.prop('checked', false);
                    }
                }
            });
            
            // Auto-select first available method if none selected
            if (!$('input[name="payment_method"]:checked').length && availableIds.length > 0) {
                $('input[value="' + availableIds[0] + '"]').prop('checked', true);
            }

            // Always ensure the selected method's form is displayed
            // This fixes the issue when only one payment method is available
            const $selectedMethod = $('input[name="payment_method"]:checked');
            if ($selectedMethod.length > 0) {
                this.showPaymentForm($selectedMethod.val());
            }

            // Show/hide info message
            this.toggleRecurringMessage(isRecurring, availableIds);
        },
        
        /**
         * Toggle recurring donation message
         */
        toggleRecurringMessage: function(isRecurring, availableMethods) {
            // Remove existing message if any
            $('.recurring-info-message').remove();
            
            if (isRecurring && availableMethods && availableMethods.length > 0) {
                // Build message based on available methods
                let methodNames = [];
                if (availableMethods.includes('stripe')) methodNames.push('Tarjeta de crédito/débito (Stripe)');
                if (availableMethods.includes('sepa-manual')) methodNames.push('Domiciliación Bancaria (SEPA)');
                if (availableMethods.includes('redsys')) methodNames.push('Redsys');
                if (availableMethods.includes('bizum') || availableMethods.includes('bizumredsys')) methodNames.push('Bizum');
                
                const methodsList = methodNames.join(', ');
                
                // Add info message above payment methods
                const message = $('<div class="recurring-info-message" style="background: #EFF6FF; border-left: 4px solid #3B82F6; padding: 12px 16px; margin-bottom: 16px; border-radius: 8px;">' +
                    '<p style="margin: 0; color: #1E40AF; font-size: 14px; line-height: 1.5;">' +
                    '<strong>ℹ️ Donaciones recurrentes:</strong> Para donaciones recurrentes están disponibles: ' + methodsList + '.' +
                    '</p>' +
                    '</div>');
                
                $('.payment-methods-grid').before(message);
            }
        },
        
        /**
         * Toggle address fields based on tax deduction
         */
        toggleAddressFields: function(e) {
            const checked = $(e.currentTarget).is(':checked');
            const $addressFields = $('.address-fields');
            
            if (checked) {
                $addressFields.slideDown();
                $addressFields.find('input, select').prop('required', true);
            } else {
                $addressFields.slideUp();
                $addressFields.find('input, select').prop('required', false);
            }
        },
        
        /**
         * Toggle payment fields based on selected method
         */
        togglePaymentFields: function(e) {
            const method = $(e.currentTarget).val();
            this.showPaymentForm(method);
        },

        /**
         * Show payment form for a specific method
         * This can be called directly or from togglePaymentFields
         */
        showPaymentForm: function(method) {
            if (!method) return;

            // Hide all payment forms
            $('.payment-form-fields').hide();

            // Show selected payment form
            const $form = $('#' + method + '-form');
            if ($form.length) {
                $form.show();

                // Mount Stripe elements based on payment method
                if (method === 'stripe') {
                    setTimeout(() => {
                        this.mountStripeElement();
                    }, 100);
                } else if (method === 'stripe_sepa_debit' || method === 'stripe_sepa') {
                    setTimeout(() => {
                        this.mountStripeSepaElement();
                    }, 100);
                }
            }
        },
        
        /**
         * Update donate button text
         */
        updateButtonText: function() {
            const amount = this.customAmount > 0 ? this.customAmount : this.selectedAmount;
            const $btn = $('#submit-donation');
            
            if (amount > 0) {
                const formatted = new Intl.NumberFormat('es-ES', {
                    style: 'currency',
                    currency: simpleDonation.currency
                }).format(amount);
                
                $btn.text(simpleDonation.i18n.donate + ' ' + formatted);
                $btn.prop('disabled', false);
            } else {
                $btn.text(simpleDonation.i18n.donate);
                $btn.prop('disabled', true);
            }
        },
        
        /**
         * Validate Spanish NIF/DNI
         * Supports: DNI (8 digits + letter), NIE (X/Y/Z + 7 digits + letter), CIF (letter + 7 digits + letter/digit)
         */
        validateNIF: function() {
            const nif = $('#nif').val().trim().toUpperCase();
            const $nifField = $('#nif');
            const $nifError = $('#nif-error');
            
            if (!nif) {
                this.showFieldError($nifField, $nifError, 'El DNI/NIF es obligatorio.');
                return false;
            }
            
            // Remove spaces and hyphens
            const nifClean = nif.replace(/[\s\-]/g, '');
            
            // DNI: 8 digits + 1 letter
            if (/^\d{8}[A-Z]$/.test(nifClean)) {
                const dniNumber = nifClean.substring(0, 8);
                const dniLetter = nifClean.substring(8, 9);
                const validLetters = 'TRWAGMYFPDXBNJZSQVHLCKE';
                const expectedLetter = validLetters[parseInt(dniNumber) % 23];
                
                if (dniLetter === expectedLetter) {
                    this.clearFieldError($nifField, $nifError);
                    return true;
                } else {
                    this.showFieldError($nifField, $nifError, 'La letra del DNI no es correcta.');
                    return false;
                }
            }
            
            // NIE: X/Y/Z + 7 digits + 1 letter
            if (/^[XYZ]\d{7}[A-Z]$/.test(nifClean)) {
                const niePrefix = nifClean.substring(0, 1);
                const nieNumber = nifClean.substring(1, 8);
                const nieLetter = nifClean.substring(8, 9);
                const validLetters = 'TRWAGMYFPDXBNJZSQVHLCKE';
                
                // Convert X/Y/Z to 0/1/2
                let prefixNumber = 0;
                if (niePrefix === 'Y') prefixNumber = 1;
                else if (niePrefix === 'Z') prefixNumber = 2;
                
                const fullNumber = prefixNumber + nieNumber;
                const expectedLetter = validLetters[parseInt(fullNumber) % 23];
                
                if (nieLetter === expectedLetter) {
                    this.clearFieldError($nifField, $nifError);
                    return true;
                } else {
                    this.showFieldError($nifField, $nifError, 'La letra del NIE no es correcta.');
                    return false;
                }
            }
            
            // CIF: Letter + 7 digits + letter/digit
            if (/^[ABCDEFGHJNPQRSUVW]\d{7}[0-9A-Z]$/.test(nifClean)) {
                // Basic CIF validation (simplified - checks format only)
                this.clearFieldError($nifField, $nifError);
                return true;
            }
            
            // If none of the formats match
            this.showFieldError($nifField, $nifError, 'Formato de DNI/NIF inválido. Use formato: 12345678A, X1234567A o A1234567B');
            return false;
        },
        
        /**
         * Clear NIF error
         */
        clearNIFError: function() {
            const $nifField = $('#nif');
            const $nifError = $('#nif-error');
            this.clearFieldError($nifField, $nifError);
        },
        
        /**
         * Validate Spanish phone number
         * Supports: 9 digits (mobile), 9 digits with +34 prefix, with or without spaces/dashes
         */
        validatePhone: function() {
            const phone = $('#phone').val().trim();
            const $phoneField = $('#phone');
            const $phoneError = $('#phone-error');
            
            // Phone is optional, so if empty, it's valid
            if (!phone) {
                this.clearFieldError($phoneField, $phoneError);
                return true;
            }
            
            // Remove spaces, dashes, parentheses, and plus signs for validation
            const phoneClean = phone.replace(/[\s\-\(\)\+]/g, '');
            
            // Check if it starts with 34 (country code) and remove it
            let phoneNumber = phoneClean;
            if (phoneClean.startsWith('34') && phoneClean.length === 11) {
                phoneNumber = phoneClean.substring(2);
            }
            
            // Spanish phone numbers should be 9 digits
            if (/^\d{9}$/.test(phoneNumber)) {
                // Check if it's a valid Spanish mobile (starts with 6, 7, 8, 9) or landline (starts with 8, 9)
                const firstDigit = phoneNumber.charAt(0);
                if (['6', '7', '8', '9'].includes(firstDigit)) {
                    this.clearFieldError($phoneField, $phoneError);
                    return true;
                } else {
                    this.showFieldError($phoneField, $phoneError, 'El número de teléfono debe comenzar con 6, 7, 8 o 9.');
                    return false;
                }
            } else {
                this.showFieldError($phoneField, $phoneError, 'Formato de teléfono inválido. Use 9 dígitos (ej: 612345678 o +34 612345678).');
                return false;
            }
        },
        
        /**
         * Clear phone error
         */
        clearPhoneError: function() {
            const $phoneField = $('#phone');
            const $phoneError = $('#phone-error');
            this.clearFieldError($phoneField, $phoneError);
        },
        
        /**
         * Handle browser invalid event for NIF
         */
        handleNIFInvalid: function(e) {
            e.preventDefault();
            const $field = $(e.target);
            const $error = $('#nif-error');
            
            if ($field[0].validity.valueMissing) {
                this.showFieldError($field, $error, 'El DNI/NIF es obligatorio.');
            } else if ($field[0].validity.patternMismatch) {
                this.showFieldError($field, $error, 'Formato de DNI/NIF inválido. Use formato: 12345678A, X1234567A o A1234567B');
            } else {
                // Run custom validation for more detailed error
                this.validateNIF();
            }
        },
        
        /**
         * Handle browser invalid event for phone
         */
        handlePhoneInvalid: function(e) {
            e.preventDefault();
            const $field = $(e.target);
            const $error = $('#phone-error');
            
            if ($field[0].validity.patternMismatch) {
                this.showFieldError($field, $error, 'Formato de teléfono inválido. Use 9 dígitos (ej: 612345678 o +34 612345678).');
            } else {
                // Run custom validation for more detailed error
                this.validatePhone();
            }
        },
        
        /**
         * Show field error
         */
        showFieldError: function($field, $errorContainer, message) {
            $field.addClass('error');
            $field.css('border-color', '#EF4444');
            
            // Create or update error container
            if ($errorContainer.length === 0) {
                $errorContainer = $('<div id="' + $field.attr('id') + '-error" class="field-error" style="color: #EF4444; font-size: 13px; margin-top: 5px;"></div>');
                $field.after($errorContainer);
            }
            
            $errorContainer.text(message).show();
        },
        
        /**
         * Clear field error
         */
        clearFieldError: function($field, $errorContainer) {
            $field.removeClass('error');
            $field.css('border-color', '');
            $errorContainer.hide();
        },
        
        /**
         * Submit donation
         */
        submitDonation: function(e) {
            e.preventDefault();
            
            const amount = this.customAmount > 0 ? this.customAmount : this.selectedAmount;
            const paymentMethod = $('input[name="payment_method"]:checked').val();
            
            // Validation
            if (amount <= 0) {
                alert(simpleDonation.i18n.select_amount);
                return;
            }
            
            if (!paymentMethod) {
                alert(simpleDonation.i18n.select_payment);
                return;
            }
            
            // Validate NIF/DNI
            if (!this.validateNIF()) {
                $('#nif').focus();
                return;
            }
            
            // Validate phone (optional but must be valid if provided)
            if ($('#phone').val().trim() && !this.validatePhone()) {
                $('#phone').focus();
                return;
            }
            
            // SEPA Manual validation
            if (paymentMethod === 'sepa-manual') {
                const iban = $('#sepa-manual-iban').val();
                const accountHolder = $('#sepa-manual-account-holder').val();
                
                if (!iban || !accountHolder) {
                    alert('Por favor, complete los campos IBAN y titular de la cuenta.');
                    return;
                }
                
                // Basic IBAN validation
                const ibanClean = iban.replace(/\s/g, '').toUpperCase();
                if (ibanClean.length < 15 || ibanClean.length > 34) {
                    $('#sepa-manual-iban-error').text('El IBAN debe tener entre 15 y 34 caracteres.').show();
                    return;
                }
                
                // Check if IBAN starts with valid country code
                if (!/^[A-Z]{2}[0-9]{2}/.test(ibanClean)) {
                    $('#sepa-manual-iban-error').text('Formato de IBAN inválido.').show();
                    return;
                }
                
                $('#sepa-manual-iban-error').hide();
            }
            
            // Show loading
            const $submitBtn = $('#submit-donation');
            const originalText = $submitBtn.text();
            $submitBtn.prop('disabled', true).text(simpleDonation.i18n.processing);
            
            // Process based on payment method
            if (paymentMethod === 'stripe') {
                this.processStripePayment(amount, originalText, $submitBtn);
            } else if (paymentMethod === 'stripe_sepa_debit' || paymentMethod === 'stripe_sepa') {
                this.processStripeSepaPayment(amount, originalText, $submitBtn);
            } else {
                this.processOtherPayment(amount, paymentMethod, originalText, $submitBtn);
            }
        },
        
        /**
         * Process Stripe payment
         */
        processStripePayment: function(amount, originalText, $submitBtn) {
            const self = this;
            
            
            // Create payment method from card element
            this.stripe.createPaymentMethod({
                type: 'card',
                card: this.cardElement,
                billing_details: {
                    name: $('#first_name').val() + ' ' + $('#last_name').val(),
                    email: $('#email').val(),
                    phone: $('#phone').val(),
                    address: {
                        line1: $('#address_1').val(),
                        line2: $('#address_2').val(),
                        city: $('#city').val(),
                        state: $('#state').val(),
                        postal_code: $('#postcode').val(),
                        country: $('#country').val()
                    }
                }
            }).then(function(result) {
                if (result.error) {
                    alert(result.error.message);
                    $submitBtn.prop('disabled', false).text(originalText);
                    return;
                }
                
                
                // Send to backend
                const formData = self.getFormData();
                formData.append('stripe_payment_method', result.paymentMethod.id);
                
                $.ajax({
                    url: simpleDonation.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        
                        if (response.status === 'redirect' && response.redirect_url) {
                            // Redirect to payment gateway (Redsys, Bizum, etc.)
                            window.location.href = response.redirect_url;
                        } else if (response.status === 'requires_confirmation' && response.client_secret) {
                            // Confirm payment on frontend (Stripe 3D Secure)
                            self.confirmStripePayment(response, $submitBtn, originalText);
                        } else if (response.status === 'completed' || response.success) {
                            self.showSuccess();
                        } else {
                            alert(response.message || simpleDonation.i18n.error);
                            $submitBtn.prop('disabled', false).text(originalText);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert(simpleDonation.i18n.error);
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                });
            });
        },
        
        /**
         * Process Stripe SEPA Direct Debit payment
         */
        processStripeSepaPayment: function(amount, originalText, $submitBtn) {
            const self = this;
            
            
            // Get account holder name and email
            const accountHolderName = $('#stripe-sepa-name').val();
            const accountHolderEmail = $('#stripe-sepa-email').val() || $('#email').val();
            
            // Validate required fields
            if (!accountHolderName || accountHolderName.trim() === '') {
                alert('Por favor ingresa el nombre del titular de la cuenta');
                $('#stripe-sepa-name').focus();
                $submitBtn.prop('disabled', false).text(originalText);
                return;
            }
            
            if (!accountHolderEmail || accountHolderEmail.trim() === '') {
                alert('Por favor ingresa el email');
                $('#stripe-sepa-email').focus();
                $submitBtn.prop('disabled', false).text(originalText);
                return;
            }
            
            // Create SEPA payment method
            this.stripe.createPaymentMethod({
                type: 'sepa_debit',
                sepa_debit: this.sepaIbanElement,
                billing_details: {
                    name: accountHolderName,
                    email: accountHolderEmail
                }
            }).then(function(result) {
                if (result.error) {
                    alert(result.error.message);
                    $submitBtn.prop('disabled', false).text(originalText);
                    return;
                }
                
                
                // Send to backend
                const formData = self.getFormData();
                formData.append('sepa_payment_method', result.paymentMethod.id);
                
                $.ajax({
                    url: simpleDonation.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        
                        if (response.status === 'completed' || response.success) {
                            self.showSuccess();
                        } else if (response.status === 'pending') {
                            // SEPA needs time to process
                            self.showSuccess('Tu domiciliación bancaria SEPA se ha configurado correctamente. Recibirás un correo de confirmación.');
                        } else {
                            alert(response.message || simpleDonation.i18n.error);
                            $submitBtn.prop('disabled', false).text(originalText);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert(simpleDonation.i18n.error);
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                });
            });
        },
        
        /**
         * Confirm Stripe payment (3D Secure, etc.)
         */
        confirmStripePayment: function(backendResponse, $submitBtn, originalText) {
            const self = this;
            
            
            this.stripe.confirmCardPayment(backendResponse.client_secret).then(function(result) {
                if (result.error) {
                    alert(result.error.message);
                    $submitBtn.prop('disabled', false).text(originalText);
                    return;
                }
                
                
                // Finalize on backend
                $.ajax({
                    url: simpleDonation.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'finalize_donation_payment',
                        nonce: simpleDonation.nonce,
                        donation_id: backendResponse.donation_id || $('#donation-form').data('donation-id'),
                        order_id: backendResponse.order_id || $('#donation-form').data('order-id'),
                        payment_intent_id: result.paymentIntent.id,
                        payment_status: result.paymentIntent.status === 'succeeded' ? 'completed' : 'failed'
                    },
                    success: function(finalizeResponse) {
                        
                        if (finalizeResponse.success) {
                            self.showSuccess();
                        } else {
                            alert(finalizeResponse.data?.message || simpleDonation.i18n.error);
                            $submitBtn.prop('disabled', false).text(originalText);
                        }
                    },
                    error: function() {
                        // Payment succeeded but finalization failed - still show success
                        self.showSuccess();
                    }
                });
            });
        },
        
        /**
         * Process other payment methods
         */
        processOtherPayment: function(amount, paymentMethod, originalText, $submitBtn) {
            const self = this;
            const formData = this.getFormData();
            
            $.ajax({
                url: simpleDonation.ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    
                    // Handle redirect (Redsys, Bizum)
                    if (response.status === 'redirect' && response.redirect_url) {
                        window.location.href = response.redirect_url;
                        return;
                    }
                    
                    // Handle success or pending
                    if (response.success || response.status === 'pending' || response.status === 'completed') {
                        self.showSuccess(response.message);
                    } else {
                        alert(response.message || simpleDonation.i18n.error);
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                },
                error: function(xhr, status, error) {
                    alert(simpleDonation.i18n.error);
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Get form data
         */
        getFormData: function() {
            const formData = new FormData();
            const amount = this.customAmount > 0 ? this.customAmount : this.selectedAmount;
            const paymentMethod = $('input[name="payment_method"]:checked').val();
            
            formData.append('action', 'process_donation_isolated');
            formData.append('nonce', simpleDonation.nonce);
            formData.append('amount', amount);
            formData.append('frequency', this.frequency);
            formData.append('payment_method', paymentMethod);
            formData.append('tax_deduction', $('#tax-deduction').is(':checked') ? 1 : 0);
            
            // Personal data
            formData.append('name', $('#first_name').val());
            formData.append('surname', $('#last_name').val());
            formData.append('email', $('#email').val());
            formData.append('nif', $('#nif').val());
            formData.append('phone', $('#phone').val());
            
            // Accept communications checkbox
            formData.append('accept_communications', $('#accept-communications').is(':checked') ? 'yes' : 'no');
            
            // Address data (always send if fields are visible/filled, not just if checkbox is checked)
            // This ensures address is saved even if user unchecks the box after filling it
            formData.append('address_1', $('#address_1').val() || '');
            formData.append('address_2', $('#address_2').val() || '');
            formData.append('city', $('#city').val() || '');
            formData.append('state', $('#state').val() || '');
            formData.append('postcode', $('#postcode').val() || '');
            // Always send country, default to ES if not set
            formData.append('country', $('#country').val() || 'ES');
            
            // SEPA Manual data
            if (paymentMethod === 'sepa-manual') {
                const iban = $('#sepa-manual-iban').val().replace(/\s/g, '').toUpperCase();
                const accountHolder = $('#sepa-manual-account-holder').val();
                
                formData.append('sepa_iban', iban);
                formData.append('sepa_account_holder', accountHolder);
            }
            
            return formData;
        },
        
        /**
         * Show success message
         */
        showSuccess: function(message) {
            // Scroll to top
            $('html, body').animate({ scrollTop: 0 }, 500, function() {
                // Show success message
                $('.donation-intro').html(
                    '<div class="intro-container" style="text-align: center; padding: 40px 20px;">' +
                    '<h2 style="color: #4CAF50; margin-bottom: 20px;">¡Gracias por tu donación!</h2>' +
                    '<p style="font-size: 18px;">' + (message || 'Tu donación ha sido procesada correctamente.') + '</p>' +
                    '<p style="margin-top: 20px;"><a href="' + window.location.href + '" class="button" style="background: #1d2327; color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 4px; display: inline-block;">Hacer otra donación</a></p>' +
                    '</div>'
                );
                
                // Hide form
                $('.donation-form-section').fadeOut();
                
                // Reload after delay
                setTimeout(function() {
                    location.reload();
                }, 5000);
            });
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        const $donationPage = $('.simple-donation-page');
        
        if ($donationPage.length) {
            DonationPage.init();
        } else {
        }
    });
    
})(jQuery);
