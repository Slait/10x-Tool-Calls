<?php
/**
 * Класс для расчета наценки на основе года товара
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Product_Markup_Price_Calculator {
    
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
        // Конструктор пустой, логика в отдельных методах
    }
    
    /**
     * Получить год товара из атрибута
     * 
     * @param WC_Product $product Объект товара
     * @return int|false Год товара или false если не найден
     */
    public function get_product_year($product) {
        if (!$product || !is_object($product)) {
            return false;
        }
        
        // Получаем атрибут "год" (пробуем разные варианты названий)
        $year_attributes = array('год', 'year', 'года', 'год_выпуска');
        
        foreach ($year_attributes as $attr_name) {
            $year_value = $product->get_attribute($attr_name);
            
            if (!empty($year_value)) {
                // Очищаем значение от лишних символов
                $year_value = preg_replace('/[^0-9]/', '', $year_value);
                
                if (is_numeric($year_value) && $year_value > 1900 && $year_value <= date('Y')) {
                    return (int) $year_value;
                }
            }
        }
        
        // Если не нашли в атрибутах, пробуем в мета-полях
        $meta_year = get_post_meta($product->get_id(), '_product_year', true);
        if (!empty($meta_year) && is_numeric($meta_year)) {
            $meta_year = (int) $meta_year;
            if ($meta_year > 1900 && $meta_year <= date('Y')) {
                return $meta_year;
            }
        }
        
        return false;
    }
    
    /**
     * Вычислить возраст товара
     * 
     * @param int $product_year Год товара
     * @return int Возраст товара в годах
     */
    public function calculate_product_age($product_year) {
        if (!$product_year || !is_numeric($product_year)) {
            return 0;
        }
        
        $current_year = (int) date('Y');
        $age = $current_year - (int) $product_year;
        
        // Возраст не может быть отрицательным
        return max(0, $age);
    }
    
    /**
     * Определить наценку на основе возраста товара
     * 
     * @param int $age Возраст товара
     * @return int Размер наценки
     */
    public function get_markup_by_age($age) {
        $options = WC_Product_Markup_Admin_Settings::get_options();
        
        // Логика определения наценки:
        // 0-3 года: neprohod
        // 3-5 лет: prohod  
        // 5+ лет: neprohod
        
        if ($age >= 3 && $age < 5) {
            return (int) $options['prohod'];
        } else {
            return (int) $options['neprohod'];
        }
    }
    
    /**
     * Получить наценку доставки
     * 
     * @return int Наценка доставки
     */
    public function get_delivery_markup() {
        $options = WC_Product_Markup_Admin_Settings::get_options();
        return (int) $options['dostavka'];
    }
    
    /**
     * Рассчитать итоговую цену с наценкой
     * 
     * @param WC_Product $product Объект товара
     * @param float $original_price Исходная цена товара
     * @return float Итоговая цена с наценкой
     */
    public function calculate_final_price($product, $original_price) {
        if (!$product || !is_numeric($original_price) || $original_price <= 0) {
            return $original_price;
        }
        
        // Получаем год товара
        $product_year = $this->get_product_year($product);
        
        if (!$product_year) {
            // Если год не найден, применяем только наценку доставки
            $delivery_markup = $this->get_delivery_markup();
            return $original_price + $delivery_markup;
        }
        
        // Вычисляем возраст
        $age = $this->calculate_product_age($product_year);
        
        // Определяем наценку по возрасту
        $age_markup = $this->get_markup_by_age($age);
        
        // Получаем наценку доставки
        $delivery_markup = $this->get_delivery_markup();
        
        // Итоговая цена = исходная цена + наценка по возрасту + наценка доставки
        $final_price = $original_price + $age_markup + $delivery_markup;
        
        // Логируем расчет для отладки
        $this->log_calculation($product, $original_price, $product_year, $age, $age_markup, $delivery_markup, $final_price);
        
        return $final_price;
    }
    
    /**
     * Логирование расчета для отладки
     * 
     * @param WC_Product $product Товар
     * @param float $original_price Исходная цена
     * @param int $product_year Год товара
     * @param int $age Возраст
     * @param int $age_markup Наценка по возрасту
     * @param int $delivery_markup Наценка доставки
     * @param float $final_price Итоговая цена
     */
    private function log_calculation($product, $original_price, $product_year, $age, $age_markup, $delivery_markup, $final_price) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $log_message = sprintf(
                'WC Product Markup - Товар ID: %d, Исходная цена: %s, Год: %d, Возраст: %d, Наценка по возрасту: %d, Наценка доставки: %d, Итоговая цена: %s',
                $product->get_id(),
                number_format($original_price, 2),
                $product_year,
                $age,
                $age_markup,
                $delivery_markup,
                number_format($final_price, 2)
            );
            
            error_log($log_message);
        }
    }
    
    /**
     * Получить информацию о расчете для отображения в админке
     * 
     * @param WC_Product $product Товар
     * @return array Массив с информацией о расчете
     */
    public function get_calculation_info($product) {
        $info = array(
            'product_year' => false,
            'age' => 0,
            'age_markup' => 0,
            'delivery_markup' => 0,
            'total_markup' => 0,
            'original_price' => 0,
            'final_price' => 0
        );
        
        if (!$product) {
            return $info;
        }
        
        $original_price = $product->get_price();
        $info['original_price'] = $original_price;
        
        $product_year = $this->get_product_year($product);
        $info['product_year'] = $product_year;
        
        if ($product_year) {
            $age = $this->calculate_product_age($product_year);
            $info['age'] = $age;
            
            $age_markup = $this->get_markup_by_age($age);
            $info['age_markup'] = $age_markup;
        }
        
        $delivery_markup = $this->get_delivery_markup();
        $info['delivery_markup'] = $delivery_markup;
        
        $info['total_markup'] = $info['age_markup'] + $info['delivery_markup'];
        $info['final_price'] = $original_price + $info['total_markup'];
        
        return $info;
    }
}