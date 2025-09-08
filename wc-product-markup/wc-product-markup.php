<?php
/**
 * Plugin Name: WC Product Markup
 * Plugin URI: https://example.com/wc-product-markup
 * Description: Плагин для автоматической наценки товаров WooCommerce на основе года производства
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: wc-product-markup
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Если файл вызван напрямую, запрещаем доступ
if (!defined('ABSPATH')) {
    exit;
}

// Проверяем, что WooCommerce активен
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p>';
        echo __('WC Product Markup требует активный плагин WooCommerce.', 'wc-product-markup');
        echo '</p></div>';
    });
    return;
}

// Определяем константы плагина
define('WC_PRODUCT_MARKUP_VERSION', '1.0.0');
define('WC_PRODUCT_MARKUP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WC_PRODUCT_MARKUP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WC_PRODUCT_MARKUP_PLUGIN_FILE', __FILE__);

/**
 * Основной класс плагина
 */
class WC_Product_Markup {
    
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
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Инициализация хуков
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Загрузка зависимостей
     */
    private function load_dependencies() {
        require_once WC_PRODUCT_MARKUP_PLUGIN_DIR . 'includes/class-admin-settings.php';
        require_once WC_PRODUCT_MARKUP_PLUGIN_DIR . 'includes/class-price-calculator.php';
        require_once WC_PRODUCT_MARKUP_PLUGIN_DIR . 'includes/class-wc-hooks.php';
        
        // Загружаем тестовый файл только в режиме отладки
        if (defined('WP_DEBUG') && WP_DEBUG) {
            require_once WC_PRODUCT_MARKUP_PLUGIN_DIR . 'test-plugin.php';
        }
    }
    
    /**
     * Инициализация плагина
     */
    public function init() {
        // Инициализируем компоненты
        WC_Product_Markup_Admin_Settings::get_instance();
        WC_Product_Markup_Price_Calculator::get_instance();
        WC_Product_Markup_WC_Hooks::get_instance();
    }
    
    /**
     * Загрузка языковых файлов
     */
    public function load_textdomain() {
        load_plugin_textdomain('wc-product-markup', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }
    
    /**
     * Активация плагина
     */
    public function activate() {
        // Устанавливаем настройки по умолчанию
        $default_options = array(
            'prohod' => 300000,
            'neprohod' => 500000,
            'dostavka' => 200000
        );
        
        add_option('wc_product_markup_options', $default_options);
        
        // Создаем таблицы если нужно
        $this->create_tables();
    }
    
    /**
     * Деактивация плагина
     */
    public function deactivate() {
        // Очистка при деактивации
    }
    
    /**
     * Создание таблиц базы данных
     */
    private function create_tables() {
        // Здесь можно добавить создание таблиц если потребуется
    }
}

// Инициализируем плагин
function wc_product_markup() {
    return WC_Product_Markup::get_instance();
}

// Запускаем плагин
wc_product_markup();