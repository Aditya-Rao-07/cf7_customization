<?php
/**
 * Plugin Name: WP Analyzer Form
 * Plugin URI: https://github.com/yourusername/wp-analyzer-form
 * Description: A WordPress plugin that integrates with Contact Form 7 to submit site analysis requests to an external WordPress analyzer server.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-analyzer-form
 * Domain Path: /languages
 * Requires: Contact Form 7
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_ANALYZER_FORM_VERSION', '1.0.0');
define('WP_ANALYZER_FORM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_ANALYZER_FORM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WP_ANALYZER_FORM_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main WP Analyzer Form Plugin Class
 */
class WP_Analyzer_Form {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        
        // Hook into Contact Form 7 if available
        if (class_exists('WPCF7_ContactForm')) {
            add_action('wpcf7_before_send_mail', array($this, 'handle_cf7_submission'), 10, 1);
        }
        
        // Plugin activation/deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('wp-analyzer-form', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        $default_options = array(
            'server_url' => 'https://domain-expertise.vercel.app',
            'default_format' => 'print',
            'cf7_form_id' => ''
        );
        
        add_option('wp_analyzer_form_options', $default_options);
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('WP Analyzer Form Settings', 'wp-analyzer-form'),
            __('WP Analyzer Form', 'wp-analyzer-form'),
            'manage_options',
            'wp-analyzer-form',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Admin initialization
     */
    public function admin_init() {
        register_setting('wp_analyzer_form_options', 'wp_analyzer_form_options', array($this, 'validate_options'));
        
        add_settings_section(
            'wp_analyzer_form_main',
            __('Main Settings', 'wp-analyzer-form'),
            array($this, 'main_section_callback'),
            'wp-analyzer-form'
        );
        
        add_settings_field(
            'server_url',
            __('External Server URL', 'wp-analyzer-form'),
            array($this, 'server_url_callback'),
            'wp-analyzer-form',
            'wp_analyzer_form_main'
        );
        
        add_settings_field(
            'default_format',
            __('Default Report Format', 'wp-analyzer-form'),
            array($this, 'default_format_callback'),
            'wp-analyzer-form',
            'wp_analyzer_form_main'
        );
        
        add_settings_field(
            'cf7_form_id',
            __('Contact Form 7 Form ID', 'wp-analyzer-form'),
            array($this, 'cf7_form_id_callback'),
            'wp-analyzer-form',
            'wp_analyzer_form_main'
        );
    }
    
    /**
     * Validate options
     */
    public function validate_options($input) {
        $output = array();
        
        // Validate server URL
        if (isset($input['server_url'])) {
            $server_url = esc_url_raw($input['server_url']);
            if (filter_var($server_url, FILTER_VALIDATE_URL)) {
                $output['server_url'] = rtrim($server_url, '/');
            } else {
                add_settings_error('wp_analyzer_form_options', 'invalid_url', __('Please enter a valid URL.', 'wp-analyzer-form'));
                $output['server_url'] = get_option('wp_analyzer_form_options')['server_url'];
            }
        }
        
        // Validate default format
        if (isset($input['default_format'])) {
            $allowed_formats = array('standard', 'print', 'landscape');
            if (in_array($input['default_format'], $allowed_formats)) {
                $output['default_format'] = sanitize_text_field($input['default_format']);
            } else {
                $output['default_format'] = 'print';
            }
        }
        
        // Validate CF7 form ID
        if (isset($input['cf7_form_id'])) {
            $cf7_form_id = sanitize_text_field($input['cf7_form_id']);
            $output['cf7_form_id'] = $cf7_form_id;
        } else {
            $output['cf7_form_id'] = '';
        }
        
        return $output;
    }
    
    /**
     * Main section callback
     */
    public function main_section_callback() {
        echo '<p>' . __('Configure the external WordPress analyzer server settings.', 'wp-analyzer-form') . '</p>';
    }
    
    /**
     * Server URL callback
     */
    public function server_url_callback() {
        $options = get_option('wp_analyzer_form_options');
        $server_url = isset($options['server_url']) ? $options['server_url'] : 'https://domain-expertise.vercel.app';
        echo '<input type="url" id="server_url" name="wp_analyzer_form_options[server_url]" value="' . esc_attr($server_url) . '" class="regular-text" />';
        echo '<p class="description">' . __('The URL of the external WordPress analyzer server (without trailing slash).', 'wp-analyzer-form') . '</p>';
    }
    
    /**
     * Default format callback
     */
    public function default_format_callback() {
        $options = get_option('wp_analyzer_form_options');
        $default_format = isset($options['default_format']) ? $options['default_format'] : 'print';
        
        $formats = array(
            'standard' => __('Standard', 'wp-analyzer-form'),
            'print' => __('Print Optimized', 'wp-analyzer-form'),
            'landscape' => __('Landscape', 'wp-analyzer-form')
        );
        
        echo '<select id="default_format" name="wp_analyzer_form_options[default_format]">';
        foreach ($formats as $value => $label) {
            echo '<option value="' . esc_attr($value) . '"' . selected($default_format, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('Default report format for analysis requests.', 'wp-analyzer-form') . '</p>';
    }
    
    /**
     * CF7 Form ID callback
     */
    public function cf7_form_id_callback() {
        $options = get_option('wp_analyzer_form_options');
        $cf7_form_id = isset($options['cf7_form_id']) ? $options['cf7_form_id'] : '';
        
        echo '<input type="text" id="cf7_form_id" name="wp_analyzer_form_options[cf7_form_id]" value="' . esc_attr($cf7_form_id) . '" class="regular-text" />';
        
        if (class_exists('WPCF7_ContactForm')) {
            echo '<p class="description">' . __('Enter the Contact Form 7 <strong>Post ID</strong> (numeric value from the URL). Leave empty to disable integration.', 'wp-analyzer-form') . '</p>';
            echo '<p class="description">' . __('<strong>How to find it:</strong> Go to Contact → Contact Forms, click "Edit" on your form, and look at the URL. The number after <code>post=</code> is your Form ID.', 'wp-analyzer-form') . '</p>';
            echo '<p class="description" style="color: #0073aa;">' . __('Example: <code>admin.php?page=wpcf7&post=27348</code> → Use <strong>27348</strong>', 'wp-analyzer-form') . '</p>';
        } else {
            echo '<p class="description" style="color: #d63638;">' . __('Contact Form 7 plugin is not installed or activated.', 'wp-analyzer-form') . '</p>';
        }
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('wp_analyzer_form_options');
                do_settings_sections('wp-analyzer-form');
                submit_button();
                ?>
            </form>
            
            <div class="card">
                <h2><?php _e('Contact Form 7 Setup', 'wp-analyzer-form'); ?></h2>
                <p><?php _e('This plugin integrates with Contact Form 7 to submit site analysis requests.', 'wp-analyzer-form'); ?></p>
                
                <h3><?php _e('Setup Steps', 'wp-analyzer-form'); ?></h3>
                <ol>
                    <li><?php _e('Install and activate Contact Form 7 plugin', 'wp-analyzer-form'); ?></li>
                    <li><?php _e('Create a new CF7 form with required fields', 'wp-analyzer-form'); ?></li>
                    <li><?php _e('Find the Form Post ID: Edit your form and look at the browser URL for <code>post=XXXXX</code>', 'wp-analyzer-form'); ?></li>
                    <li><?php _e('Enter the numeric Post ID in the setting above (e.g., 27348)', 'wp-analyzer-form'); ?></li>
                    <li><?php _e('Add the CF7 form to your page', 'wp-analyzer-form'); ?></li>
                </ol>
                
                <h3><?php _e('Required CF7 Fields', 'wp-analyzer-form'); ?></h3>
                <ul>
                    <li><code>website-url</code> - <?php _e('URL field (required)', 'wp-analyzer-form'); ?></li>
                    <li><code>email</code> - <?php _e('Email field (required)', 'wp-analyzer-form'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    /**
     * Handle CF7 form submission
     */
    public function handle_cf7_submission($contact_form) {
        // Get plugin options
        $options = get_option('wp_analyzer_form_options');
        $target_form_id = isset($options['cf7_form_id']) ? trim($options['cf7_form_id']) : '';
        
        // Check if CF7 form ID is configured
        if (empty($target_form_id)) {
            error_log('WP Analyzer Form - No CF7 form ID configured');
            return;
        }
        
        // Get submitted form ID (can be numeric or alphanumeric)
        $submitted_form_id = $contact_form->id();
        
        // Convert both to strings for comparison
        $target_form_id_str = (string) $target_form_id;
        $submitted_form_id_str = (string) $submitted_form_id;
        
        // Only process if this is our target form
        if ($submitted_form_id_str !== $target_form_id_str) {
            error_log('WP Analyzer Form - Form ID mismatch. Expected: ' . $target_form_id_str . ', Got: ' . $submitted_form_id_str);
            return;
        }
        
        // Skip CF7's mail sending since our API handles email delivery
        $contact_form->skip_mail = true;
        error_log('WP Analyzer Form - Skipping CF7 mail (API will send email)');
        
        // Log that we're processing this form
        error_log('WP Analyzer Form - Processing CF7 form ID: ' . $submitted_form_id);
        
        // Get submission instance
        $submission = WPCF7_Submission::get_instance();
        
        if (!$submission) {
            error_log('WP Analyzer Form - Could not get CF7 submission instance');
            return;
        }
        
        // Get posted data
        $posted_data = $submission->get_posted_data();
        
        // Log received data
        error_log('WP Analyzer Form - CF7 Posted Data: ' . print_r($posted_data, true));
        
        // Extract fields
        $url = isset($posted_data['website-url']) ? esc_url_raw($posted_data['website-url']) : '';
        $email = isset($posted_data['email']) ? sanitize_email($posted_data['email']) : '';
        
        // Validate required fields
        if (empty($url) || empty($email)) {
            error_log('WP Analyzer Form - Missing required fields (url or email)');
            return;
        }
        
        // Validate email
        if (!is_email($email)) {
            error_log('WP Analyzer Form - Invalid email: ' . $email);
            return;
        }
        
        // Validate URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            error_log('WP Analyzer Form - Invalid URL: ' . $url);
            return;
        }
        
        // Get format from settings
        $format = isset($options['default_format']) ? $options['default_format'] : 'print';
        
        // Send to analyzer API (non-blocking)
        $this->send_to_analyzer_api($url, $email, $format);
        
        error_log('WP Analyzer Form - CF7 submission processed successfully');
    }
    
    /**
     * Send data to analyzer API (non-blocking)
     */
    private function send_to_analyzer_api($url, $email, $format) {
        // Get server URL from options
        $options = get_option('wp_analyzer_form_options');
        $server_url = isset($options['server_url']) ? $options['server_url'] : 'https://domain-expertise.vercel.app';
        
        // Prepare request data
        $request_data = array(
            'url' => $url,
            'email' => $email,
            'format' => $format
        );
        
        // Log the request
        error_log('WP Analyzer Form - Sending to API: ' . json_encode($request_data));
        
        // Make NON-BLOCKING request to external server
        $response = wp_remote_post($server_url . '/api/analyze/email', array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($request_data),
            'timeout' => 0.01,
            'blocking' => false,
            'sslverify' => false
        ));
        
        // Only log errors, don't return them to user
        if (is_wp_error($response)) {
            error_log('WP Analyzer Form - API Error: ' . $response->get_error_message());
        } else {
            error_log('WP Analyzer Form - API request sent successfully (non-blocking)');
        }
    }
}

// Initialize the plugin
WP_Analyzer_Form::get_instance();
