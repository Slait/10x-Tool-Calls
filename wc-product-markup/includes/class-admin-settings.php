<?php
/**
 * Класс для управления настройками плагина в админке
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Product_Markup_Admin_Settings {
    
    /**
     * Единственный экземпляр класса
     */
    private static $instance = null;
    
    /**
     * Получить экземпляр класса
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Конструктор
     */
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'init_settings'));
    }
    
    /**
     * Добавление пункта меню в админку
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Настройки наценки товаров', 'wc-product-markup'),
            __('Наценка товаров', 'wc-product-markup'),
            'manage_woocommerce',
            'wc-product-markup-settings',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Инициализация настроек
     */
    public function init_settings() {
        register_setting(
            'wc_product_markup_settings',
            'wc_product_markup_options',
            array($this, 'validate_options')
        );
        
        add_settings_section(
            'wc_product_markup_main_section',
            __('Основные настройки наценки', 'wc-product-markup'),
            array($this, 'main_section_callback'),
            'wc-product-markup-settings'
        );
        
        // Поле для наценки "проход"
        add_settings_field(
            'prohod',
            __('Наценка "проход" (3-5 лет)', 'wc-product-markup'),
            array($this, 'prohod_field_callback'),
            'wc-product-markup-settings',
            'wc_product_markup_main_section'
        );
        
        // Поле для наценки "непроход"
        add_settings_field(
            'neprohod',
            __('Наценка "непроход" (0-3 и 5+ лет)', 'wc-product-markup'),
            array($this, 'neprohod_field_callback'),
            'wc-product-markup-settings',
            'wc_product_markup_main_section'
        );
        
        // Поле для наценки доставки
        add_settings_field(
            'dostavka',
            __('Наценка доставки', 'wc-product-markup'),
            array($this, 'dostavka_field_callback'),
            'wc-product-markup-settings',
            'wc_product_markup_main_section'
        );
    }
    
    /**
     * Описание основной секции
     */
    public function main_section_callback() {
        echo '<p>' . __('Настройте размеры наценок для товаров в зависимости от их возраста.', 'wc-product-markup') . '</p>';
    }
    
    /**
     * Поле для наценки "проход"
     */
    public function prohod_field_callback() {
        $options = get_option('wc_product_markup_options');
        $value = isset($options['prohod']) ? $options['prohod'] : 300000;
        echo '<input type="number" name="wc_product_markup_options[prohod]" value="' . esc_attr($value) . '" min="0" step="1000" />';
        echo '<p class="description">' . __('Наценка для товаров возрастом от 3 до 5 лет (в рублях)', 'wc-product-markup') . '</p>';
    }
    
    /**
     * Поле для наценки "непроход"
     */
    public function neprohod_field_callback() {
        $options = get_option('wc_product_markup_options');
        $value = isset($options['neprohod']) ? $options['neprohod'] : 500000;
        echo '<input type="number" name="wc_product_markup_options[neprohod]" value="' . esc_attr($value) . '" min="0" step="1000" />';
        echo '<p class="description">' . __('Наценка для товаров возрастом от 0 до 3 лет и от 5 лет (в рублях)', 'wc-product-markup') . '</p>';
    }
    
    /**
     * Поле для наценки доставки
     */
    public function dostavka_field_callback() {
        $options = get_option('wc_product_markup_options');
        $value = isset($options['dostavka']) ? $options['dostavka'] : 200000;
        echo '<input type="number" name="wc_product_markup_options[dostavka]" value="' . esc_attr($value) . '" min="0" step="1000" />';
        echo '<p class="description">' . __('Дополнительная наценка за доставку (в рублях)', 'wc-product-markup') . '</p>';
    }
    
    /**
     * Валидация настроек
     */
    public function validate_options($input) {
        $output = array();
        
        // Валидация prohod
        if (isset($input['prohod'])) {
            $output['prohod'] = absint($input['prohod']);
        }
        
        // Валидация neprohod
        if (isset($input['neprohod'])) {
            $output['neprohod'] = absint($input['neprohod']);
        }
        
        // Валидация dostavka
        if (isset($input['dostavka'])) {
            $output['dostavka'] = absint($input['dostavka']);
        }
        
        return $output;
    }
    
    /**
     * Страница настроек в админке
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="notice notice-info">
                <p><strong><?php _e('Как работает плагин:', 'wc-product-markup'); ?></strong></p>
                <ul>
                    <li><?php _e('Плагин автоматически добавляет наценку к цене товара на основе атрибута "год"', 'wc-product-markup'); ?></li>
                    <li><?php _e('Возраст товара = текущий год - год товара', 'wc-product-markup'); ?></li>
                    <li><?php _e('0-3 года и 5+ лет: наценка "непроход"', 'wc-product-markup'); ?></li>
                    <li><?php _e('3-5 лет: наценка "проход"', 'wc-product-markup'); ?></li>
                    <li><?php _e('К итоговой цене добавляется наценка доставки', 'wc-product-markup'); ?></li>
                </ul>
            </div>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('wc_product_markup_settings');
                do_settings_sections('wc-product-markup-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Получить настройки плагина
     */
    public static function get_options() {
        $default_options = array(
            'prohod' => 300000,
            'neprohod' => 500000,
            'dostavka' => 200000
        );
        
        $options = get_option('wc_product_markup_options', $default_options);
        return wp_parse_args($options, $default_options);
    }
}