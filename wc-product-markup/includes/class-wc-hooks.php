<?php
/**
 * Класс для интеграции с хуками WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Product_Markup_WC_Hooks {
    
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
    }
    
    /**
     * Инициализация хуков WooCommerce
     */
    private function init_hooks() {
        // Хуки для изменения цены товара
        add_filter('woocommerce_product_get_price', array($this, 'modify_product_price'), 10, 2);
        add_filter('woocommerce_product_get_regular_price', array($this, 'modify_product_price'), 10, 2);
        add_filter('woocommerce_product_get_sale_price', array($this, 'modify_product_price'), 10, 2);
        
        // Хуки для вариативных товаров
        add_filter('woocommerce_product_variation_get_price', array($this, 'modify_product_price'), 10, 2);
        add_filter('woocommerce_product_variation_get_regular_price', array($this, 'modify_product_price'), 10, 2);
        add_filter('woocommerce_product_variation_get_sale_price', array($this, 'modify_product_price'), 10, 2);
        
        // Хуки для корзины
        add_action('woocommerce_before_calculate_totals', array($this, 'modify_cart_item_prices'), 10, 1);
        
        // Хуки для отображения цены в админке товара
        add_action('woocommerce_product_options_pricing', array($this, 'add_pricing_info_to_admin'));
        
        // Хуки для отображения информации о наценке в админке
        add_action('woocommerce_product_data_panels', array($this, 'add_markup_info_panel'));
    }
    
    /**
     * Модификация цены товара
     * 
     * @param float $price Цена товара
     * @param WC_Product $product Объект товара
     * @return float Модифицированная цена
     */
    public function modify_product_price($price, $product) {
        // Проверяем, что это валидный товар и цена больше 0
        if (!$product || !is_object($product) || !is_numeric($price) || $price <= 0) {
            return $price;
        }
        
        // Получаем калькулятор цен
        $calculator = WC_Product_Markup_Price_Calculator::get_instance();
        
        // Рассчитываем итоговую цену
        $final_price = $calculator->calculate_final_price($product, $price);
        
        return $final_price;
    }
    
    /**
     * Модификация цен товаров в корзине
     * 
     * @param WC_Cart $cart Объект корзины
     */
    public function modify_cart_item_prices($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        
        if (did_action('woocommerce_before_calculate_totals') >= 2) {
            return;
        }
        
        $calculator = WC_Product_Markup_Price_Calculator::get_instance();
        
        foreach ($cart->get_cart() as $cart_item) {
            $product = $cart_item['data'];
            
            if ($product && is_object($product)) {
                $original_price = $product->get_price();
                $final_price = $calculator->calculate_final_price($product, $original_price);
                
                $product->set_price($final_price);
            }
        }
    }
    
    /**
     * Добавление информации о наценке в админку товара
     */
    public function add_pricing_info_to_admin() {
        global $post;
        
        if (!$post) {
            return;
        }
        
        $product = wc_get_product($post->ID);
        if (!$product) {
            return;
        }
        
        $calculator = WC_Product_Markup_Price_Calculator::get_instance();
        $info = $calculator->get_calculation_info($product);
        
        echo '<div class="options_group">';
        echo '<h4>' . __('Информация о наценке', 'wc-product-markup') . '</h4>';
        
        if ($info['product_year']) {
            echo '<p><strong>' . __('Год товара:', 'wc-product-markup') . '</strong> ' . $info['product_year'] . '</p>';
            echo '<p><strong>' . __('Возраст товара:', 'wc-product-markup') . '</strong> ' . $info['age'] . ' ' . __('лет', 'wc-product-markup') . '</p>';
            echo '<p><strong>' . __('Наценка по возрасту:', 'wc-product-markup') . '</strong> ' . number_format($info['age_markup'], 0, ',', ' ') . ' ' . __('руб.', 'wc-product-markup') . '</p>';
        } else {
            echo '<p><strong>' . __('Год товара не указан', 'wc-product-markup') . '</strong></p>';
            echo '<p><strong>' . __('Наценка по возрасту:', 'wc-product-markup') . '</strong> 0 ' . __('руб.', 'wc-product-markup') . '</p>';
        }
        
        echo '<p><strong>' . __('Наценка доставки:', 'wc-product-markup') . '</strong> ' . number_format($info['delivery_markup'], 0, ',', ' ') . ' ' . __('руб.', 'wc-product-markup') . '</p>';
        echo '<p><strong>' . __('Общая наценка:', 'wc-product-markup') . '</strong> ' . number_format($info['total_markup'], 0, ',', ' ') . ' ' . __('руб.', 'wc-product-markup') . '</p>';
        echo '<p><strong>' . __('Исходная цена:', 'wc-product-markup') . '</strong> ' . number_format($info['original_price'], 2, ',', ' ') . ' ' . __('руб.', 'wc-product-markup') . '</p>';
        echo '<p><strong>' . __('Итоговая цена:', 'wc-product-markup') . '</strong> ' . number_format($info['final_price'], 2, ',', ' ') . ' ' . __('руб.', 'wc-product-markup') . '</p>';
        
        echo '</div>';
    }
    
    /**
     * Добавление панели с информацией о наценке
     */
    public function add_markup_info_panel() {
        global $post;
        
        if (!$post) {
            return;
        }
        
        $product = wc_get_product($post->ID);
        if (!$product) {
            return;
        }
        
        $calculator = WC_Product_Markup_Price_Calculator::get_instance();
        $info = $calculator->get_calculation_info($product);
        
        ?>
        <div id="wc_product_markup_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <h3><?php _e('Расчет наценки товара', 'wc-product-markup'); ?></h3>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Год товара', 'wc-product-markup'); ?></th>
                        <td>
                            <?php if ($info['product_year']): ?>
                                <?php echo $info['product_year']; ?>
                            <?php else: ?>
                                <span style="color: #d63638;"><?php _e('Не указан', 'wc-product-markup'); ?></span>
                                <p class="description">
                                    <?php _e('Добавьте атрибут "год" к товару для автоматического расчета наценки.', 'wc-product-markup'); ?>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    
                    <?php if ($info['product_year']): ?>
                    <tr>
                        <th scope="row"><?php _e('Возраст товара', 'wc-product-markup'); ?></th>
                        <td><?php echo $info['age']; ?> <?php _e('лет', 'wc-product-markup'); ?></td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Наценка по возрасту', 'wc-product-markup'); ?></th>
                        <td>
                            <?php echo number_format($info['age_markup'], 0, ',', ' '); ?> <?php _e('руб.', 'wc-product-markup'); ?>
                            <p class="description">
                                <?php if ($info['age'] >= 3 && $info['age'] < 5): ?>
                                    <?php _e('Применена наценка "проход" (3-5 лет)', 'wc-product-markup'); ?>
                                <?php else: ?>
                                    <?php _e('Применена наценка "непроход" (0-3 или 5+ лет)', 'wc-product-markup'); ?>
                                <?php endif; ?>
                            </p>
                        </td>
                    </tr>
                    <?php endif; ?>
                    
                    <tr>
                        <th scope="row"><?php _e('Наценка доставки', 'wc-product-markup'); ?></th>
                        <td><?php echo number_format($info['delivery_markup'], 0, ',', ' '); ?> <?php _e('руб.', 'wc-product-markup'); ?></td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Общая наценка', 'wc-product-markup'); ?></th>
                        <td><strong><?php echo number_format($info['total_markup'], 0, ',', ' '); ?> <?php _e('руб.', 'wc-product-markup'); ?></strong></td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Исходная цена', 'wc-product-markup'); ?></th>
                        <td><?php echo number_format($info['original_price'], 2, ',', ' '); ?> <?php _e('руб.', 'wc-product-markup'); ?></td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Итоговая цена', 'wc-product-markup'); ?></th>
                        <td><strong style="color: #2271b1; font-size: 16px;"><?php echo number_format($info['final_price'], 2, ',', ' '); ?> <?php _e('руб.', 'wc-product-markup'); ?></strong></td>
                    </tr>
                </table>
                
                <p class="description">
                    <?php _e('Наценка рассчитывается автоматически на основе года товара и настроек плагина.', 'wc-product-markup'); ?>
                </p>
            </div>
        </div>
        <?php
    }
}