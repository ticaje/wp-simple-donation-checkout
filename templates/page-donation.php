<?php
/**
 * Template for Unified Donation Page
 * 
 * @package Simple_Donation_System
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Check if returning from payment gateway
$donation_success = isset($_GET['donation_success']) && $_GET['donation_success'] == '1';
$donation_cancelled = isset($_GET['donation_cancelled']) && $_GET['donation_cancelled'] == '1';
$order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;

// Check if we're in test mode (configured in admin)
$is_test_mode = get_option('simple_donation_test_mode', false);
?>

<div id="primary" class="content-area simple-donation-page">
    
    <?php if ($donation_success) : ?>
    <!-- Success Message from Payment Gateway -->
    <div class="donation-success-message" style="background: #10B981; color: white; padding: 20px; text-align: center; margin: 20px auto; max-width: 800px; border-radius: 8px;">
        <h2 style="margin: 0 0 10px 0; font-size: 24px;">✓ <?php _e('Thank you for your donation!', 'simple-donation-system'); ?></h2>
        <p style="margin: 0; font-size: 16px;"><?php _e('Your payment has been processed successfully. You will receive a confirmation email shortly.', 'simple-donation-system'); ?></p>
        <?php if ($order_id) : 
            $order = wc_get_order($order_id);
            if ($order && $order->get_status() === 'pending' && $is_test_mode):
        ?>
        <div style="margin-top: 15px; padding: 15px; background: rgba(255,255,255,0.2); border-radius: 6px;">
            <p style="margin: 0 0 10px 0; font-size: 14px; opacity: 0.95;">
                ⚠️ <?php _e('Test Mode: Order is pending automatic confirmation.', 'simple-donation-system'); ?>
            </p>
            <button id="complete-order-btn" 
                    style="background: white; color: #10B981; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 14px;"
                    onclick="completeOrderManually(<?php echo $order_id; ?>)">
                <?php _e('Complete Order Manually', 'simple-donation-system'); ?>
            </button>
            <p style="margin: 10px 0 0 0; font-size: 12px; opacity: 0.8;">
                (<?php _e('Disable Test Mode in Settings when publishing to production', 'simple-donation-system'); ?>)
            </p>
        </div>
        <?php endif; ?>
        <p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;">Número de orden: #<?php echo $order_id; ?></p>
        <?php endif; ?>
        <script>
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
            
            // Function to complete order manually (for local testing)
            function completeOrderManually(orderId) {
                const btn = document.getElementById('complete-order-btn');
                btn.disabled = true;
                btn.textContent = '<?php _e('Completing...', 'simple-donation-system'); ?>';
                
                jQuery.ajax({
                    url: simpleDonation.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'complete_donation_order',
                        nonce: simpleDonation.nonce,
                        order_id: orderId
                    },
                    success: function(response) {
                        if (response.success) {
                            btn.style.background = '#10B981';
                            btn.style.color = 'white';
                            btn.textContent = '✓ <?php _e('Order Completed!', 'simple-donation-system'); ?>';
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            alert('Error: ' + response.data.message);
                            btn.disabled = false;
                            btn.textContent = '<?php _e('Retry', 'simple-donation-system'); ?>';
                        }
                    },
                    error: function() {
                        alert('<?php _e('Error completing order', 'simple-donation-system'); ?>');
                        btn.disabled = false;
                        btn.textContent = '<?php _e('Retry', 'simple-donation-system'); ?>';
                    }
                });
            }
            
            // Auto-redirect after 10 seconds if order is completed
            <?php if (!$order || $order->get_status() !== 'pending'): ?>
            setTimeout(function() {
                window.location.href = '<?php echo home_url('/' . get_option('simple_donation_page_slug', 'donation') . '/'); ?>';
            }, 5000);
            <?php endif; ?>
        </script>
    </div>
    <?php endif; ?>
    
    <?php if ($donation_cancelled) : ?>
    <!-- Cancellation Message from Payment Gateway -->
    <div class="donation-cancelled-message" style="background: #EF4444; color: white; padding: 20px; text-align: center; margin: 20px auto; max-width: 800px; border-radius: 8px;">
        <h2 style="margin: 0 0 10px 0; font-size: 24px;">❌ Pago Cancelado</h2>
        <p style="margin: 0; font-size: 16px;">El pago no se ha completado. Si has experimentado algún problema, por favor inténtalo de nuevo.</p>
        <?php if ($order_id) : ?>
        <p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;">Número de orden: #<?php echo $order_id; ?></p>
        <?php endif; ?>
        <button onclick="clearUrlAndReload()" 
                style="margin-top: 15px; background: white; color: #EF4444; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 14px;">
            Intentar de Nuevo
        </button>
        <script>
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
            
            function clearUrlAndReload() {
                const donation_slug = '<?php echo get_option('simple_donation_page_slug', 'donation'); ?>';
                window.location.href = '/' + donation_slug + '/';
            }
            
            // Auto-redirect after 10 seconds
            setTimeout(function() {
                clearUrlAndReload();
            }, 10000);
        </script>
    </div>
    <?php endif; ?>
    
    <!-- Hero Section -->
    <div class="donation-hero" <?php 
        $hero_image = get_option('simple_donation_hero_image', '');
        if ($hero_image) {
            echo 'style="background-image: url(' . esc_url($hero_image) . ');"';
        }
    ?>>
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1 class="hero-title"><?php echo esc_html(get_option('simple_donation_hero_title', 'Ayúdanos a seguir ayudando')); ?></h1>
        </div>
    </div>

    <!-- Introduction -->
    <div class="donation-intro">
        <div class="intro-container">
            <p class="intro-text">
                <?php 
                $intro_text = get_option('simple_donation_intro_text', 'En <strong>' . esc_html(get_bloginfo('name')) . '</strong>, creemos en la fuerza de la comunidad y en la capacidad de cada individuo para marcar una diferencia. Con tu donación, podemos seguir impulsando proyectos que transforman vidas.');
                echo wp_kses_post($intro_text);
                ?>
            </p>
            <?php 
            $thanks_heading = get_option('simple_donation_thanks_heading', 'Gracias por tu donación');
            if (!empty($thanks_heading)) : 
            ?>
            <h2 class="intro-heading"><?php echo esc_html($thanks_heading); ?></h2>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Form Section -->
    <div class="donation-form-section" id="donation-form-section" <?php 
        $form_background = get_option('simple_donation_form_background', '');
        if (!empty($form_background)) {
            echo 'style="background-image: url(' . esc_url($form_background) . '); background-repeat: no-repeat; background-position: center top; background-size: auto;"';
        }
    ?>>
        <div class="donation-container">
            
            <!-- Amount & Frequency Section - Outside white box -->
            <div class="amount-frequency-section">
                <div class="amount-frequency-grid">
                    <!-- Left Column: Icon and Texts -->
                    <div class="amount-info-column">
                        <?php 
                        $info_section_image = get_option('simple_donation_info_section_image', '');
                        $info_section_title = get_option('simple_donation_info_section_title', __('HOW MUCH WOULD YOU LIKE TO CONTRIBUTE?', 'simple-donation-system'));
                        $info_section_subtitle = get_option('simple_donation_info_section_subtitle', __('Select the amount and frequency of your donation.', 'simple-donation-system'));
                        ?>
                        
                        <div class="section-icon">
                            <?php if (!empty($info_section_image)) : ?>
                                <img src="<?php echo esc_url($info_section_image); ?>" 
                                     alt="<?php echo esc_attr($info_section_title); ?>" 
                                     style="width: 20%; height: auto; display: block; object-fit: contain;">
                            <?php else : ?>
                                <!-- Default SVG icon -->
                                <svg width="64" height="64" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M24 36C30.6274 36 36 30.6274 36 24C36 17.3726 30.6274 12 24 12C17.3726 12 12 17.3726 12 24C12 30.6274 17.3726 36 24 36Z" stroke="currentColor" stroke-width="2"/>
                                    <path d="M24 18V30M18 24H30" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <h3 class="section-title-main"><?php echo esc_html($info_section_title); ?></h3>
                        <p class="section-subtitle-main"><?php echo esc_html($info_section_subtitle); ?></p>
                    </div>
                    
                    <!-- Right Column: Amounts and Frequency -->
                    <div class="amount-controls-column">
                        <!-- Row 1: Amount Buttons -->
                        <div class="amount-selector">
                            <?php
                            // Get preset amounts from settings
                            $preset_amounts = get_option('simple_donation_amounts', '10,20,50');
                            $amounts_array = array_map('trim', explode(',', $preset_amounts));
                            
                            foreach ($amounts_array as $amount) {
                                if (!empty($amount) && is_numeric($amount)) {
                                    echo '<button type="button" class="amount-btn" data-amount="' . esc_attr($amount) . '">' . esc_html($amount) . ' €</button>';
                                }
                            }
                            
                            // Check if custom amount is enabled
                            $enable_custom = get_option('simple_donation_enable_custom_amount', true);
                            if ($enable_custom) :
                            ?>
                            <input type="number" 
                                   id="custom-amount" 
                                   name="custom_amount" 
                                   class="amount-input-custom" 
                                   placeholder="<?php esc_attr_e('Other amount', 'simple-donation-system'); ?>"
                                   min="1" 
                                   step="1">
                            <?php endif; ?>
                        </div>
                        
                        <!-- Row 2: Frequency Buttons -->
                        <div class="frequency-selector">
                            <?php
                            // FREE version: Only one-time donations available
                            // PRO version would allow: monthly, quarterly, biannual, annual
                            $frequency_labels = array(
                                'one-time' => __('ONE-TIME', 'simple-donation-system'),
                            );
                            
                            // Always show only one-time in FREE version
                            echo '<button type="button" class="frequency-btn active" data-frequency="one-time">' . esc_html($frequency_labels['one-time']) . '</button>';
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Donation Form Container -->
            <div class="donation-form-container" id="donation-form-container">
                <form id="donation-form" class="donation-form">

                    <!-- Personal Data Section -->
                <div class="form-section personal-data-section">
                    <h3 class="section-title-orange"><?php _e('Personal Information', 'simple-donation-system'); ?></h3>
                    
                    <div class="form-row">
                        <div class="form-field">
                            <label for="first_name"><?php _e('First Name', 'simple-donation-system'); ?> <span class="required">*</span></label>
                            <input type="text" id="first_name" name="first_name" required>
                        </div>
                        <div class="form-field">
                            <label for="last_name"><?php _e('Last Name', 'simple-donation-system'); ?> <span class="required">*</span></label>
                            <input type="text" id="last_name" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-field">
                            <label for="nif"><?php _e('ID/Tax Number - Official identification document', 'simple-donation-system'); ?> <span class="required">*</span></label>
                            <?php
                            // Get validator for operating country
                            $operating_country = get_option('simple_donation_operating_country', 'ES');
                            $validator = DocumentValidatorRegistry::getValidator($operating_country);
                            $document_type_name = $validator->getDocumentTypeName();
                            $document_placeholder = $validator->getPlaceholder();
                            
                            // Get pattern based on validator (for HTML5 validation)
                            // Spanish validator uses specific pattern, generic uses more flexible pattern
                            $is_spanish = ($operating_country === 'ES');
                            $pattern = $is_spanish 
                                ? '(\d{8}[A-Z])|([XYZ]\d{7}[A-Z])|([ABCDEFGHJNPQRSUVW]\d{7}[0-9A-Z])'
                                : '[A-Z0-9\s\-\.]{4,20}';
                            $title_text = $is_spanish 
                                ? __('Format: DNI (12345678A), NIE (X1234567A) or CIF (A1234567B)', 'simple-donation-system')
                                : sprintf(__('Enter your %s', 'simple-donation-system'), esc_html($document_type_name));
                            ?>
                            <input type="text" 
                                   id="nif" 
                                   name="nif" 
                                   required 
                                   pattern="<?php echo esc_attr($pattern); ?>"
                                   placeholder="<?php echo esc_attr($document_placeholder); ?>" 
                                   maxlength="20" 
                                   style="text-transform: uppercase;"
                                   title="<?php echo esc_attr($title_text); ?>"
                                   autocomplete="off">
                            <div id="nif-error" class="field-error" style="color: #EF4444; font-size: 13px; margin-top: 5px; display: none;"></div>
                            <p class="description" style="margin: 5px 0 0 0; font-size: 12px; color: #6B7280;">
                                <?php 
                                if ($is_spanish) {
                                    _e('Format: DNI (12345678A), NIE (X1234567A) or CIF (A1234567B)', 'simple-donation-system');
                                } else {
                                    echo sprintf(__('Enter your %s', 'simple-donation-system'), esc_html($document_type_name));
                                }
                                ?>
                            </p>
                        </div>
                        <div class="form-field">
                            <label for="phone"><?php _e('Contact Phone', 'simple-donation-system'); ?></label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   pattern="[\+]?[0-9\s\-\(\)]{9,15}"
                                   placeholder="612345678" 
                                   maxlength="20"
                                   title="<?php esc_attr_e('Format: 9 digits (e.g., 612345678 or +34 612345678)', 'simple-donation-system'); ?>">
                            <div id="phone-error" class="field-error" style="color: #EF4444; font-size: 13px; margin-top: 5px; display: none;"></div>
                            <p class="description" style="margin: 5px 0 0 0; font-size: 12px; color: #6B7280;">
                                <?php _e('Format: 9 digits (e.g., 612345678 or +34 612345678)', 'simple-donation-system'); ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-field form-field-full">
                            <label for="email"><?php _e('Email Address', 'simple-donation-system'); ?> <span class="required">*</span></label>
                            <input type="email" id="email" name="email" required>
                        </div>
                    </div>
                    
                    <?php
                    // FREE version: Tax deduction is a PRO feature
                    $is_free_version = !simple_donation_is_pro();
                    if (!$is_free_version) :
                    ?>
                    <div class="form-field checkbox-field">
                        <label class="checkbox-label">
                            <input type="checkbox" id="tax-deduction" name="tax_deduction">
                            <span class="checkbox-text">
                                <?php _e('I want to deduct my contribution on my tax return', 'simple-donation-system'); ?> 
                                <span class="info-icon" title="<?php esc_attr_e('To deduct your donation we need your complete tax address', 'simple-donation-system'); ?>">ℹ</span>
                            </span>
                        </label>
                    </div>
                    
                    <div class="address-fields" id="address-fields" style="display: none;">
                        <div class="form-row address-row-main">
                            <div class="form-field">
                                <label for="address_1"><?php _e('Address', 'simple-donation-system'); ?></label>
                                <input type="text" id="address_1" name="address_1">
                            </div>
                            <div class="form-field">
                                <label for="address_2"><?php _e('Address Line 2 (Optional)', 'simple-donation-system'); ?></label>
                                <input type="text" id="address_2" name="address_2">
                            </div>
                        </div>
                        
                        <div class="form-row address-row-main">
                            <div class="form-field">
                                <label for="postcode"><?php _e('Postal Code', 'simple-donation-system'); ?></label>
                                <input type="text" id="postcode" name="postcode">
                            </div>
                            <div class="form-field">
                                <label for="city"><?php _e('City', 'simple-donation-system'); ?></label>
                                <input type="text" id="city" name="city">
                            </div>
                        </div>
                        
                        <div class="form-row address-row-details">
                            <div class="form-field">
                                <label for="state"><?php _e('State/Province', 'simple-donation-system'); ?></label>
                                <input type="text" id="state" name="state">
                            </div>
                            <div class="form-field">
                                <label for="country"><?php _e('Country', 'simple-donation-system'); ?></label>
                                <select id="country" name="country" required>
                                    <?php
                                    // Get operating country setting
                                    $operating_country = get_option('simple_donation_operating_country', 'ES');
                                    
                                    // FREE version: Only show operating country
                                    // Get country name from WooCommerce or use fallback
                                    if (class_exists('WooCommerce') && function_exists('WC')) {
                                        $all_countries = WC()->countries->get_countries();
                                        $country_name = isset($all_countries[$operating_country]) 
                                            ? $all_countries[$operating_country]
                                            : $operating_country;
                                    } else {
                                        // Fallback: Basic Spanish names
                                        $basic_names = array(
                                            'ES' => 'España', 'PT' => 'Portugal', 'FR' => 'Francia', 
                                            'DE' => 'Alemania', 'IT' => 'Italia', 'GB' => 'Reino Unido',
                                            'US' => 'Estados Unidos', 'MX' => 'México', 'AR' => 'Argentina',
                                        );
                                        $country_name = isset($basic_names[$operating_country])
                                            ? $basic_names[$operating_country]
                                            : $operating_country;
                                    }
                                    
                                    // Check if site is in Spanish for translation
                                    $locale = get_locale();
                                    $is_spanish = (strpos($locale, 'es') === 0);
                                    $spanish_names = array(
                                        'ES' => 'España', 'PT' => 'Portugal', 'FR' => 'Francia', 'DE' => 'Alemania',
                                        'IT' => 'Italia', 'GB' => 'Reino Unido', 'US' => 'Estados Unidos',
                                    );
                                    
                                    // Use Spanish name if available and site is in Spanish
                                    if ($is_spanish && isset($spanish_names[$operating_country])) {
                                        $display_name = $spanish_names[$operating_country];
                                    } else {
                                        $display_name = $country_name;
                                    }
                                    
                                    // Output single option (FREE version: only operating country)
                                    echo '<option value="' . esc_attr($operating_country) . '" selected>' . esc_html($display_name) . '</option>';
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <?php endif; // End tax deduction PRO feature ?>
                </div>

                <!-- Payment Method Section -->
                <div class="form-section payment-method-section">
                    <h3 class="section-title-orange"><?php _e('Payment Method', 'simple-donation-system'); ?></h3>
                    
                    <div class="payment-methods-grid" id="payment-methods-container">
                        <?php
                        // Get payment methods (SSR)
                        global $simple_donation_system;
                        if (!$simple_donation_system) {
                            $simple_donation_system = new Simple_Donation_System();
                        }
                        
                        $payment_methods = $simple_donation_system->get_available_payment_methods_array();
                        
                        // Create logos array for easy access in info boxes
                        $payment_logos = array();
                        foreach ($payment_methods as $method) {
                            $payment_logos[$method['id']] = array(
                                'icon_url' => $method['icon_url'],
                                'fallback_icon' => $method['fallback_icon'],
                                'title' => $method['title']
                            );
                        }
                        
                        // Get bank account details (from plugin settings or WooCommerce BACS as fallback)
                        $plugin_bank_account = array(
                            'account_name' => get_option('simple_donation_bank_account_name', ''),
                            'bank_name' => get_option('simple_donation_bank_name', ''),
                            'iban' => get_option('simple_donation_iban', ''),
                            'bic' => get_option('simple_donation_bic', ''),
                            'account_number' => get_option('simple_donation_account_number', ''),
                            'cif' => get_option('simple_donation_org_cif', '')
                        );
                        
                        // Check if plugin has bank details configured
                        $has_plugin_bank = !empty($plugin_bank_account['iban']);
                        
                        if ($has_plugin_bank) {
                            // Use plugin settings
                            $bacs_accounts = array($plugin_bank_account);
                        } else {
                            // Fallback to WooCommerce BACS settings
                            $bacs_accounts = array();
                            if (class_exists('WC_Gateway_BACS')) {
                                $bacs_gateway = new WC_Gateway_BACS();
                                $bacs_accounts = $bacs_gateway->account_details;
                            }
                        }
                        
                        if (empty($payment_methods)) :
                        ?>
                            <div style="text-align: center; padding: 20px; color: #E53935;">
                                <?php _e('No payment methods available. Please configure payment gateways in WooCommerce.', 'simple-donation-system'); ?>
                            </div>
                        <?php else : ?>
                            <?php foreach ($payment_methods as $method) : ?>
                                <label class="payment-method-card">
                                    <input type="radio" 
                                           name="payment_method" 
                                           value="<?php echo esc_attr($method['id']); ?>" 
                                           <?php checked($method['is_default'], true); ?>>
                                    <span class="payment-card-content">
                                        <span class="payment-label"><?php echo esc_html($method['title']); ?></span>
                                        <?php if (!empty($method['icon_url'])) : ?>
                                            <img src="<?php echo esc_url($method['icon_url']); ?>" 
                                                 alt="<?php echo esc_attr($method['title']); ?>" 
                                                 class="payment-icon-img">
                                        <?php else : ?>
                                            <span class="payment-icon"><?php echo $method['fallback_icon']; ?></span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Stripe Card Form -->
                    <div class="payment-form-fields" id="stripe-form" style="display: block; margin-top: 20px;">
                        <div class="form-field">
                            <label for="card-element" style="display: block; margin-bottom: 10px; font-weight: 500; color: #374151; font-size: 15px;">
                                <?php _e('Card Information', 'simple-donation-system'); ?> <span class="required">*</span>
                            </label>
                            <div id="card-element" style="padding: 16px; border: 2px solid #E5E7EB; border-radius: 8px; background: #fff; min-height: 50px; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.08);">
                                <!-- Stripe Elements inserta el formulario aquí -->
                            </div>
                            <div id="card-errors" role="alert" style="color: #EF4444; margin-top: 10px; font-size: 14px; min-height: 20px;"></div>
                        </div>
                    </div>
                    
                    <!-- Bank Transfer Info -->
                    <div class="payment-form-fields" id="bacs-form" style="display: none; margin-top: 20px;">
                        <div class="payment-info-box" style="background: #EFF6FF; padding: 15px; border-radius: 8px; border-left: 4px solid #3B82F6;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <?php if (!empty($payment_logos['bacs']['icon_url'])) : ?>
                                    <img src="<?php echo esc_url($payment_logos['bacs']['icon_url']); ?>" 
                                         alt="BACS" 
                                         style="height: 24px; width: auto;">
                                <?php endif; ?>
                                <strong style="font-size: 14px;"><?php echo isset($payment_logos['bacs']) ? esc_html($payment_logos['bacs']['title']) : __('Bank Transfer', 'simple-donation-system'); ?></strong>
                            </div>
                            <p style="margin: 0 0 12px 0; font-size: 14px;">
                                <?php _e('By clicking "Donate Now" <strong>you will receive a confirmation email with your order number</strong>. You can then make the transfer with our account details:', 'simple-donation-system'); ?>
                            </p>
                            
                            <?php if (!empty($bacs_accounts)) : ?>
                                <?php foreach ($bacs_accounts as $account) : ?>
                                    <div style="background: white; padding: 12px; border-radius: 6px; margin-bottom: 10px; border: 1px solid #DBEAFE;">
                                        <?php if (!empty($account['account_name'])) : ?>
                                            <div style="margin-bottom: 6px;">
                                                <strong style="font-size: 13px; color: #1E40AF;"><?php _e('Account Holder:', 'simple-donation-system'); ?></strong>
                                                <span style="font-size: 13px; color: #1F2937;"><?php echo esc_html($account['account_name']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($account['bank_name'])) : ?>
                                            <div style="margin-bottom: 6px;">
                                                <strong style="font-size: 13px; color: #1E40AF;"><?php _e('Bank:', 'simple-donation-system'); ?></strong>
                                                <span style="font-size: 13px; color: #1F2937;"><?php echo esc_html($account['bank_name']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($account['iban'])) : ?>
                                            <div style="margin-bottom: 6px;">
                                                <strong style="font-size: 13px; color: #1E40AF;">IBAN:</strong>
                                                <span style="font-size: 13px; color: #1F2937; font-family: monospace; background: #FEF3C7; padding: 2px 6px; border-radius: 3px;"><?php echo esc_html($account['iban']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($account['bic'])) : ?>
                                            <div style="margin-bottom: 6px;">
                                                <strong style="font-size: 13px; color: #1E40AF;">BIC/SWIFT:</strong>
                                                <span style="font-size: 13px; color: #1F2937; font-family: monospace;"><?php echo esc_html($account['bic']); ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($account['cif'])) : ?>
                                            <div style="margin-bottom: 6px;">
                                                <strong style="font-size: 13px; color: #1E40AF;"><?php _e('CIF/NIF:', 'simple-donation-system'); ?></strong>
                                                <span style="font-size: 13px; color: #1F2937;"><?php echo esc_html($account['cif']); ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($account['account_number'])) : ?>
                                            <div style="margin-bottom: 6px;">
                                                <strong style="font-size: 13px; color: #1E40AF;"><?php _e('Account Number:', 'simple-donation-system'); ?></strong>
                                                <span style="font-size: 13px; color: #1F2937; font-family: monospace;"><?php echo esc_html($account['account_number']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($account['sort_code'])) : ?>
                                            <div>
                                                <strong style="font-size: 13px; color: #1E40AF;">Código:</strong>
                                                <span style="font-size: 13px; color: #1F2937; font-family: monospace;"><?php echo esc_html($account['sort_code']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <p style="margin: 0 0 10px 0; font-size: 13px; color: #92400E;">
                                    <strong>ℹ️ Nota:</strong> Los datos bancarios completos se incluirán en el email de confirmación.
                                </p>
                            <?php endif; ?>
                            
                            <div style="background: #FEF3C7; padding: 12px; border-radius: 6px; margin-top: 12px; border-left: 4px solid #F59E0B;">
                                <p style="margin: 0 0 8px 0; font-size: 13px; color: #92400E;">
                                    <strong>📧 Recibirás por email:</strong>
                                </p>
                                <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #92400E;">
                                    <li><strong>Número de orden</strong> (úsalo como concepto/referencia)</li>
                                    <li><strong>Importe exacto</strong> a transferir</li>
                                    <li><strong>Confirmación</strong> de tu donación registrada</li>
                                </ul>
                            </div>
                            
                            <p style="margin: 12px 0 0 0; font-size: 13px; color: #1E40AF;">
                                <strong>💡 Recuerda:</strong> Es importante indicar el número de orden en el concepto de la transferencia para que podamos identificarla y confirmarla.
                            </p>
                        </div>
                    </div>
                    
                    <!-- SEPA Manual Direct Debit Form -->
                    <div class="payment-form-fields" id="sepa-manual-form" style="display: none; margin-top: 20px;">
                        <div class="payment-info-box" style="background: #F0F9FF; padding: 20px; border-radius: 8px; border-left: 4px solid #0EA5E9;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                                <strong style="font-size: 16px; color: #0369A1;"><?php _e('Autorización de Domiciliación Bancaria', 'simple-donation-system'); ?></strong>
                            </div>
                            <p style="margin: 0 0 15px 0; font-size: 14px; color: #334155;">
                                <?php _e('Al proporcionar tu IBAN, nos autorizas a enviar instrucciones a tu banco para que cargue el importe en tu cuenta. Tienes derecho a un reembolso por parte de tu banco según los términos y condiciones de tu acuerdo bancario.', 'simple-donation-system'); ?>
                            </p>
                            
                            <div class="form-field" style="margin-bottom: 15px;">
                                <label for="sepa-manual-iban" style="display: block; margin-bottom: 8px; font-weight: 500; color: #374151; font-size: 15px;">
                                    <?php _e('IBAN', 'simple-donation-system'); ?> <span class="required">*</span>
                                </label>
                                <input type="text" 
                                       id="sepa-manual-iban" 
                                       name="sepa_manual_iban" 
                                       placeholder="ES00 0000 0000 0000 0000 0000" 
                                       maxlength="34"
                                       style="width: 100%; padding: 12px 16px; border: 2px solid #E5E7EB; border-radius: 8px; font-family: monospace; font-size: 14px; transition: all 0.3s ease; text-transform: uppercase;"
                                       onfocus="this.style.borderColor='#0EA5E9'"
                                       onblur="this.style.borderColor='#E5E7EB'">
                                <p class="description" style="margin: 5px 0 0 0; font-size: 12px; color: #6B7280;">
                                    <?php _e('Enter your International Bank Account Number (IBAN)', 'simple-donation-system'); ?>
                                </p>
                                <div id="sepa-manual-iban-error" style="color: #EF4444; margin-top: 5px; font-size: 13px; display: none;"></div>
                            </div>
                            
                            <div class="form-field" style="margin-bottom: 15px;">
                                <label for="sepa-manual-account-holder" style="display: block; margin-bottom: 8px; font-weight: 500; color: #374151; font-size: 15px;">
                                    <?php _e('Account Holder', 'simple-donation-system'); ?> <span class="required">*</span>
                                </label>
                                <input type="text" 
                                       id="sepa-manual-account-holder" 
                                       name="sepa_manual_account_holder" 
                                       placeholder="<?php esc_attr_e('Full name as it appears on the bank account', 'simple-donation-system'); ?>"
                                       style="width: 100%; padding: 12px 16px; border: 2px solid #E5E7EB; border-radius: 8px; font-size: 14px; transition: all 0.3s ease;"
                                       onfocus="this.style.borderColor='#0EA5E9'"
                                       onblur="this.style.borderColor='#E5E7EB'">
                                <p class="description" style="margin: 5px 0 0 0; font-size: 12px; color: #6B7280;">
                                    <?php _e('Enter the account holder\'s name', 'simple-donation-system'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SEPA Form (Generic) -->
                    <div class="payment-form-fields" id="sepa_debit-form" style="display: none; margin-top: 20px;">
                        <div class="form-field">
                            <label for="sepa-iban">
                                IBAN <span class="required">*</span>
                                <span class="info-icon" title="Formato: ES00 0000 0000 0000 0000 0000">ℹ</span>
                            </label>
                            <input type="text" 
                                   id="sepa-iban" 
                                   name="sepa_iban" 
                                   placeholder="ES00 0000 0000 0000 0000 0000"
                                   maxlength="34"
                                   style="text-transform: uppercase;">
                        </div>
                        <div class="form-field">
                            <label for="sepa-account-holder">
                                <?php _e('Account Holder', 'simple-donation-system'); ?> <span class="required">*</span>
                            </label>
                            <input type="text" 
                                   id="sepa-account-holder" 
                                   name="sepa_account_holder"
                                   placeholder="Nombre completo del titular">
                        </div>
                        <div class="payment-info-box" style="background: #EFF6FF; padding: 15px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #3B82F6;">
                            <p style="margin: 0; font-size: 14px; color: #1E40AF;">
                                <strong>ℹ️ Domiciliación bancaria SEPA</strong><br>
                                Al proporcionar tu IBAN y confirmar este pago, autorizas a <?php echo get_bloginfo('name'); ?> 
                                a enviar instrucciones a tu banco para debitar tu cuenta. Tienes derecho a un reembolso de tu 
                                banco bajo los términos y condiciones de tu acuerdo con tu banco.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Stripe SEPA Form -->
                    <div class="payment-form-fields" id="stripe_sepa_debit-form" style="display: none; margin-top: 20px;">
                        <div class="form-field">
                            <label for="stripe-sepa-iban-element" style="display: block; margin-bottom: 10px; font-weight: 500; color: #374151; font-size: 15px;">
                                IBAN <span class="required">*</span>
                            </label>
                            <div id="stripe-sepa-iban-element" style="padding: 16px; border: 2px solid #E5E7EB; border-radius: 8px; background: #fff; min-height: 50px; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.08);">
                                <!-- Stripe SEPA Element inserta el campo aquí -->
                            </div>
                            <div id="stripe-sepa-errors" role="alert" style="color: #EF4444; margin-top: 10px; font-size: 14px; min-height: 20px;"></div>
                        </div>
                        <div class="form-field">
                            <label for="stripe-sepa-name">
                                Nombre completo <span class="required">*</span>
                            </label>
                            <input type="text" 
                                   id="stripe-sepa-name" 
                                   name="stripe_sepa_name"
                                   placeholder="Nombre del titular de la cuenta"
                                   data-required="true">
                        </div>
                        <div class="form-field">
                            <label for="stripe-sepa-email">
                                Email <span class="required">*</span>
                            </label>
                            <input type="email" 
                                   id="stripe-sepa-email" 
                                   name="stripe_sepa_email"
                                   placeholder="correo@ejemplo.com"
                                   data-required="true">
                        </div>
                        <div class="payment-info-box" style="background: #EFF6FF; padding: 15px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #635BFF;">
                            <p style="margin: 0; font-size: 14px; color: #1E40AF;">
                                <strong>🔒 Pago seguro con Stripe</strong><br>
                                Al proporcionar tu IBAN y confirmar este pago, autorizas a <?php echo get_bloginfo('name'); ?> 
                                y Stripe, nuestro proveedor de servicios de pago, a enviar instrucciones a tu banco para debitar 
                                tu cuenta según estas instrucciones. Tienes derecho a un reembolso de tu banco bajo los términos 
                                y condiciones de tu acuerdo con tu banco.
                            </p>
                        </div>
                    </div>
                    
                    <!-- SEPA Alias (for stripe_sepa) -->
                    <div class="payment-form-fields" id="stripe_sepa-form" style="display: none; margin-top: 20px;">
                        <!-- Same as stripe_sepa_debit -->
                    </div>
                    
                    <!-- SEPA Alias (for sepa) -->
                    <div class="payment-form-fields" id="sepa-form" style="display: none; margin-top: 20px;">
                        <!-- Same as sepa_debit -->
                    </div>
                    
                    <!-- Bizum Info -->
                    <div class="payment-form-fields" id="bizum-form" style="display: none; margin-top: 20px;">
                        <div class="payment-info-box" style="background: #FFF7ED; padding: 15px; border-radius: 8px; border-left: 4px solid #F97316;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <?php if (!empty($payment_logos['bizum']['icon_url'])) : ?>
                                    <img src="<?php echo esc_url($payment_logos['bizum']['icon_url']); ?>" 
                                         alt="Bizum" 
                                         style="height: 24px; width: auto;">
                                <?php endif; ?>
                                <strong style="font-size: 14px;"><?php echo isset($payment_logos['bizum']) ? esc_html($payment_logos['bizum']['title']) : __('Pay with Bizum', 'simple-donation-system'); ?></strong>
                            </div>
                            <p style="margin: 0 0 8px 0; font-size: 14px;"><?php _e('By clicking "Donate Now", you will be redirected to the secure Bizum platform to complete your payment.', 'simple-donation-system'); ?></p>
                            <p style="margin: 0; font-size: 13px; color: #92400E;">
                                <strong>ℹ️ <?php _e('Note:', 'simple-donation-system'); ?></strong> <?php _e('You will need to have the Bizum app installed on your mobile to complete the transaction.', 'simple-donation-system'); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Redsys/Servired Info -->
                    <div class="payment-form-fields" id="redsys-form" style="display: none; margin-top: 20px;">
                        <div class="payment-info-box" style="background: #FEF2F2; padding: 15px; border-radius: 8px; border-left: 4px solid #DC2626;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <?php if (!empty($payment_logos['redsys']['icon_url'])) : ?>
                                    <img src="<?php echo esc_url($payment_logos['redsys']['icon_url']); ?>" 
                                         alt="Redsys" 
                                         style="height: 24px; width: auto;">
                                <?php endif; ?>
                                <strong style="font-size: 14px;"><?php echo isset($payment_logos['redsys']) ? esc_html($payment_logos['redsys']['title']) : 'Pago con Redsys/Servired'; ?></strong>
                            </div>
                            <p style="margin: 0 0 8px 0; font-size: 14px;"><?php _e('By clicking "Donate Now", you will be redirected to the secure Redsys payment gateway to complete your transaction.', 'simple-donation-system'); ?></p>
                            <p style="margin: 0; font-size: 13px; color: #991B1B;">
                                <strong>🔒 <?php _e('Security:', 'simple-donation-system'); ?></strong> <?php _e('All transactions are protected by the Redsys banking security system.', 'simple-donation-system'); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Bizum Redsys Alias -->
                    <div class="payment-form-fields" id="bizumredsys-form" style="display: none; margin-top: 20px;">
                        <!-- Same as bizum-form -->
                        <div class="payment-info-box" style="background: #FFF7ED; padding: 15px; border-radius: 8px; border-left: 4px solid #F97316;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <?php 
                                $bizum_logo = isset($payment_logos['bizumredsys']) ? $payment_logos['bizumredsys'] : (isset($payment_logos['bizum']) ? $payment_logos['bizum'] : null);
                                if ($bizum_logo && !empty($bizum_logo['icon_url'])) : 
                                ?>
                                    <img src="<?php echo esc_url($bizum_logo['icon_url']); ?>" 
                                         alt="Bizum" 
                                         style="height: 24px; width: auto;">
                                <?php endif; ?>
                                <strong style="font-size: 14px;"><?php echo $bizum_logo ? esc_html($bizum_logo['title']) : __('Pay with Bizum', 'simple-donation-system'); ?></strong>
                            </div>
                            <p style="margin: 0 0 8px 0; font-size: 14px;"><?php _e('By clicking "Donate Now", you will be redirected to the secure Bizum platform to complete your payment.', 'simple-donation-system'); ?></p>
                            <p style="margin: 0; font-size: 13px; color: #92400E;">
                                <strong>ℹ️ <?php _e('Note:', 'simple-donation-system'); ?></strong> <?php _e('You will need to have the Bizum app installed on your mobile to complete the transaction.', 'simple-donation-system'); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Privacy Section -->
                <div class="form-section privacy-section">
                    <div class="privacy-text">
                        <?php 
                        // Get privacy settings
                        $privacy_text = get_option('simple_donation_privacy_text', '');
                        $privacy_page_id = get_option('simple_donation_privacy_page', 0);
                        $privacy_new_tab = get_option('simple_donation_privacy_new_tab', true);
                        
                        // Build privacy link - opens in modal instead of new page
                        $privacy_link = '';
                        if ($privacy_page_id) {
                            $privacy_link = '<a href="#" class="privacy-policy-link" data-privacy-page-id="' . esc_attr($privacy_page_id) . '">' . esc_html__('Privacy Policy', 'simple-donation-system') . '</a>';
                        }
                        
                        // Use custom text or default
                        if (empty($privacy_text)) {
                            $default_text = sprintf(
                                __('<strong>%s</strong> will process your personal data to manage and process your request and send you information - including by electronic means - about activities, campaigns and similar initiatives. In "Privacy Policy" you can learn how to exercise your rights of access, rectification, deletion, limitation, portability and opposition.', 'simple-donation-system'),
                                get_bloginfo('name')
                            );
                            // Replace privacy link placeholder if it exists
                            if (!empty($privacy_link) && strpos($default_text, 'Privacy Policy') !== false) {
                                $default_text = str_replace('Privacy Policy', $privacy_link, $default_text);
                            }
                            // Allow HTML tags including data attributes for links
                            $allowed_html = wp_kses_allowed_html('post');
                            $allowed_html['a']['data-privacy-page-id'] = true;
                            echo wp_kses($default_text, $allowed_html);
                        } else {
                            // Replace {privacy_link} placeholder with actual link
                            $text_with_link = str_replace('{privacy_link}', $privacy_link, $privacy_text);
                            // Allow HTML tags including data attributes for links
                            $allowed_html = wp_kses_allowed_html('post');
                            $allowed_html['a']['data-privacy-page-id'] = true;
                            echo wp_kses($text_with_link, $allowed_html);
                        }
                        ?>
                    </div>
                    
                    <div class="form-field checkbox-field">
                        <label class="checkbox-label">
                            <input type="checkbox" id="accept-privacy" name="accept_privacy" required>
                            <span class="checkbox-text">
                                <?php 
                                if ($privacy_link) {
                                    // Use wp_kses to allow data attributes
                                    $allowed_html = wp_kses_allowed_html('post');
                                    $allowed_html['a']['data-privacy-page-id'] = true;
                                    $link_html = wp_kses($privacy_link, $allowed_html);
                                    printf(__('I have read, understand and accept the %s', 'simple-donation-system'), $link_html);
                                } else {
                                    _e('I have read, understand and accept the privacy policy', 'simple-donation-system');
                                }
                                ?>
                            </span>
                        </label>
                    </div>
                    
                    <div class="form-field checkbox-field">
                        <label class="checkbox-label">
                            <input type="checkbox" id="accept-communications" name="accept_communications" value="yes">
                            <span class="checkbox-text">
                                <?php printf(__('Check this box if you want to receive communications related to <strong>%s</strong>', 'simple-donation-system'), esc_html(get_bloginfo('name'))); ?>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="form-section submit-section">
                    <div class="donation-errors" style="display: none;"></div>
                    
                    <button type="submit" id="submit-donation" class="btn-submit-donation">
                        <span class="btn-text"><?php _e('DONATE NOW', 'simple-donation-system'); ?> <span class="btn-amount">50€</span></span>
                        <span class="btn-spinner" style="display: none;"></span>
                    </button>
                </div>

                </form>
            </div><!-- .donation-form-container -->

        </div>
    </div>

</div>

<!-- Privacy Policy Modal -->
<div id="privacy-policy-modal" class="privacy-modal" aria-hidden="true">
    <div class="privacy-modal-overlay"></div>
    <div class="privacy-modal-content">
        <div class="privacy-modal-header">
            <h2 class="privacy-modal-title"><?php _e('Privacy Policy', 'simple-donation-system'); ?></h2>
            <button type="button" class="privacy-modal-close" aria-label="<?php esc_attr_e('Close', 'simple-donation-system'); ?>">&times;</button>
        </div>
        <div class="privacy-modal-body">
            <div class="privacy-modal-loading">
                <p><?php _e('Loading...', 'simple-donation-system'); ?></p>
            </div>
            <div class="privacy-modal-content-inner"></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Adjust background position to align with donation-form-container
    function adjustBackgroundPosition() {
        var $section = $('#donation-form-section');
        var $container = $('#donation-form-container');
        
        if ($section.length && $container.length && $section.css('background-image') !== 'none') {
            var sectionTop = $section.offset().top;
            var containerTop = $container.offset().top;
            var offsetY = containerTop - sectionTop;
            
            // Apply the calculated offset to background position
            $section.css('background-position', 'center ' + offsetY + 'px');
        }
    }
    
    // Run on load
    adjustBackgroundPosition();
    
    // Run on window resize
    $(window).on('resize', adjustBackgroundPosition);
    
    // Privacy Policy Modal - Simple cross-browser compatible version
    (function() {
        var $modal = $('#privacy-policy-modal');
        var $loading = $modal.find('.privacy-modal-loading');
        var $content = $modal.find('.privacy-modal-content-inner');
        var cache = {};

        if (!$modal.length) return;

        // Open modal - just toggle class, CSS handles the rest
        function openModal(pageId) {
            $modal.addClass('is-open');
            $modal.attr('aria-hidden', 'false');
            $('body').css('overflow', 'hidden');

            // Check cache first
            if (cache[pageId]) {
                $loading.hide();
                $content.html(cache[pageId]).show();
                return;
            }

            // Show loading
            $loading.show();
            $content.hide();

            // Load via AJAX
            $.ajax({
                url: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
                type: 'POST',
                data: {
                    action: 'get_privacy_page_content',
                    page_id: pageId,
                    nonce: '<?php echo esc_js(wp_create_nonce('privacy_page_content')); ?>'
                },
                success: function(response) {
                    $loading.hide();
                    if (response && response.success && response.data) {
                        cache[pageId] = response.data;
                        $content.html(response.data).show();
                    } else {
                        $content.html('<p><?php esc_attr_e('Error loading content.', 'simple-donation-system'); ?></p>').show();
                    }
                },
                error: function() {
                    $loading.hide();
                    $content.html('<p><?php esc_attr_e('Error loading content.', 'simple-donation-system'); ?></p>').show();
                }
            });
        }

        // Close modal - just remove class
        function closeModal() {
            $modal.removeClass('is-open');
            $modal.attr('aria-hidden', 'true');
            $('body').css('overflow', '');
        }

        // Click on privacy link
        $(document).on('click', '.privacy-policy-link', function(e) {
            e.preventDefault();
            var pageId = $(this).attr('data-privacy-page-id') || $(this).data('privacy-page-id');
            if (pageId) {
                openModal(pageId);
            }
            return false;
        });

        // Close on X button or overlay click
        $modal.on('click', '.privacy-modal-close, .privacy-modal-overlay', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close on ESC
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $modal.hasClass('is-open')) {
                closeModal();
            }
        });
    })();
});
</script>

<?php
get_footer();
