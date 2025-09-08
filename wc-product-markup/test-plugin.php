<?php
/**
 * Тестовый файл для проверки работы плагина WC Product Markup
 * 
 * ВНИМАНИЕ: Этот файл предназначен только для тестирования!
 * Не загружайте его на продакшн сайт.
 */

// Если файл вызван напрямую, запрещаем доступ
if (!defined('ABSPATH')) {
    exit;
}

class WC_Product_Markup_Test {
    
    /**
     * Запустить тесты
     */
    public static function run_tests() {
        echo '<div class="wrap">';
        echo '<h1>Тестирование плагина WC Product Markup</h1>';
        
        // Проверяем, что WooCommerce активен
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-error"><p>WooCommerce не активен!</p></div>';
            return;
        }
        
        // Проверяем, что наш плагин активен
        if (!class_exists('WC_Product_Markup')) {
            echo '<div class="notice notice-error"><p>Плагин WC Product Markup не активен!</p></div>';
            return;
        }
        
        echo '<div class="notice notice-success"><p>Все необходимые плагины активны!</p></div>';
        
        // Тестируем калькулятор цен
        self::test_price_calculator();
        
        // Тестируем настройки
        self::test_settings();
        
        echo '</div>';
    }
    
    /**
     * Тестирование калькулятора цен
     */
    private static function test_price_calculator() {
        echo '<h2>Тестирование калькулятора цен</h2>';
        
        $calculator = WC_Product_Markup_Price_Calculator::get_instance();
        
        // Создаем тестовый товар
        $test_product = new WC_Product_Simple();
        $test_product->set_name('Тестовый товар');
        $test_product->set_price(1000000); // 1 000 000 руб
        
        echo '<h3>Тест 1: Товар 2020 года (возраст 5 лет)</h3>';
        $test_product->set_attribute('год', '2020');
        $final_price = $calculator->calculate_final_price($test_product, 1000000);
        echo '<p>Исходная цена: 1 000 000 руб</p>';
        echo '<p>Итоговая цена: ' . number_format($final_price, 0, ',', ' ') . ' руб</p>';
        echo '<p>Ожидаемая цена: 1 700 000 руб (наценка "непроход" 500 000 + доставка 200 000)</p>';
        
        echo '<h3>Тест 2: Товар 2022 года (возраст 3 года)</h3>';
        $test_product->set_attribute('год', '2022');
        $final_price = $calculator->calculate_final_price($test_product, 1000000);
        echo '<p>Исходная цена: 1 000 000 руб</p>';
        echo '<p>Итоговая цена: ' . number_format($final_price, 0, ',', ' ') . ' руб</p>';
        echo '<p>Ожидаемая цена: 1 500 000 руб (наценка "проход" 300 000 + доставка 200 000)</p>';
        
        echo '<h3>Тест 3: Товар без указанного года</h3>';
        $test_product->set_attribute('год', '');
        $final_price = $calculator->calculate_final_price($test_product, 1000000);
        echo '<p>Исходная цена: 1 000 000 руб</p>';
        echo '<p>Итоговая цена: ' . number_format($final_price, 0, ',', ' ') . ' руб</p>';
        echo '<p>Ожидаемая цена: 1 200 000 руб (только наценка доставки 200 000)</p>';
        
        echo '<h3>Тест 4: Товар 2025 года (будущий год)</h3>';
        $test_product->set_attribute('год', '2025');
        $final_price = $calculator->calculate_final_price($test_product, 1000000);
        echo '<p>Исходная цена: 1 000 000 руб</p>';
        echo '<p>Итоговая цена: ' . number_format($final_price, 0, ',', ' ') . ' руб</p>';
        echo '<p>Ожидаемая цена: 1 200 000 руб (некорректный год, только наценка доставки)</p>';
    }
    
    /**
     * Тестирование настроек
     */
    private static function test_settings() {
        echo '<h2>Тестирование настроек</h2>';
        
        $options = WC_Product_Markup_Admin_Settings::get_options();
        
        echo '<h3>Текущие настройки:</h3>';
        echo '<ul>';
        echo '<li>Наценка "проход" (3-5 лет): ' . number_format($options['prohod'], 0, ',', ' ') . ' руб</li>';
        echo '<li>Наценка "непроход" (0-3 и 5+ лет): ' . number_format($options['neprohod'], 0, ',', ' ') . ' руб</li>';
        echo '<li>Наценка доставки: ' . number_format($options['dostavka'], 0, ',', ' ') . ' руб</li>';
        echo '</ul>';
        
        // Проверяем значения по умолчанию
        $default_prohod = 300000;
        $default_neprohod = 500000;
        $default_dostavka = 200000;
        
        echo '<h3>Проверка значений по умолчанию:</h3>';
        echo '<ul>';
        echo '<li>Наценка "проход": ' . ($options['prohod'] == $default_prohod ? '✅' : '❌') . ' (ожидается: ' . number_format($default_prohod, 0, ',', ' ') . ' руб)</li>';
        echo '<li>Наценка "непроход": ' . ($options['neprohod'] == $default_neprohod ? '✅' : '❌') . ' (ожидается: ' . number_format($default_neprohod, 0, ',', ' ') . ' руб)</li>';
        echo '<li>Наценка доставки: ' . ($options['dostavka'] == $default_dostavka ? '✅' : '❌') . ' (ожидается: ' . number_format($default_dostavka, 0, ',', ' ') . ' руб)</li>';
        echo '</ul>';
    }
}

// Добавляем пункт меню для тестирования (только для администраторов)
add_action('admin_menu', function() {
    if (current_user_can('manage_options')) {
        add_submenu_page(
            'tools.php',
            'Тест WC Product Markup',
            'Тест наценки товаров',
            'manage_options',
            'wc-product-markup-test',
            array('WC_Product_Markup_Test', 'run_tests')
        );
    }
});