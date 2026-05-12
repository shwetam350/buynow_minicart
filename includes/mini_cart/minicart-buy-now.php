<?php
if (!defined('ABSPATH')) exit;

class PayuMiniCartBuyNow {

    public function __construct() {
        add_action('woocommerce_widget_shopping_cart_buttons', [$this, 'minicart_buynow_with_payu_cb'], 20);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_minicart_buy_now_script']);

        add_action('wp_ajax_custom_minicart_buy_now', [$this, 'custom_minicart_buy_now_function']);
        add_action('wp_ajax_nopriv_custom_minicart_buy_now', [$this, 'custom_minicart_buy_now_function']);
        add_action('wp', [$this, 'remove_proceed_to_checkout_action'], 20);
    }

    public function enqueue_minicart_buy_now_script() {
        wp_enqueue_script(
            'minicart-buy-now-js',
            plugin_dir_url(__FILE__) . 'minicart-buy-now.js',
            ['jquery'],
            null,
            true
        );
        wp_localize_script('minicart-buy-now-js', 'minicart_ajax_object', [
            'ajax_url' => WC()->ajax_url(),
            'nonce' => wp_create_nonce('minicart_buy_now_nonce')
        ]);
    }

    public function remove_proceed_to_checkout_action()
    {
        
        remove_action('woocommerce_widget_shopping_cart_buttons', 'woocommerce_widget_shopping_cart_proceed_to_checkout', 20);
    }

    public function minicart_buynow_with_payu_cb() {
        ?>
        <a href="javascript:void(0);" class="button checkout wc-forward payu-mini-checkout">Buy Now with PayU</a>
        <div class="minicart-buy-now-loader" style="display:none;">
            <img src="<?php echo esc_url(plugins_url('images/Loading.gif', __FILE__)); ?>" alt="Loading..." />
        </div>
        <?php
    }

    public function custom_minicart_buy_now_function() {
        
        if (WC()->cart->is_empty()) {
            wp_send_json_error(['message' => 'Cart is empty']);
        }

        $customer_id = get_current_user_id();
        $wc_customer = WC()->cart->get_customer();

        // Billing data
        $billing = [
            'first_name' => $wc_customer->get_billing_first_name() ?: 'test',
            'last_name'  => $wc_customer->get_billing_last_name() ?: 'test',
            'email'      => $wc_customer->get_billing_email() ?: ($customer_id ? get_userdata($customer_id)->user_email : 'test@gmail.com'),
            'phone'      => $wc_customer->get_billing_phone() ?: '1234567890',
            'address_1'  => $wc_customer->get_billing_address() ?: 'address',
            'city'       => $wc_customer->get_billing_city() ?: 'Noida',
            'state'      => $wc_customer->get_billing_state() ?: 'UP',
            'postcode'   => $wc_customer->get_billing_postcode() ?: '201301',
            'country'    => $wc_customer->get_billing_country() ?: 'IN',
        ];

        // Shipping data (fallback to billing if empty)
        $shipping = [
            'first_name' => $wc_customer->get_shipping_first_name() ?: $billing['first_name'],
            'last_name'  => $wc_customer->get_shipping_last_name() ?: $billing['last_name'],
            'email'      => get_user_meta($customer_id, 'shipping_email', true) ?: $billing['email'],
            'phone'      => $wc_customer->get_shipping_phone() ?: $billing['phone'],
            'address_1'  => $wc_customer->get_shipping_address() ?: $billing['address_1'],
            'city'       => $wc_customer->get_shipping_city() ?: $billing['city'],
            'state'      => $wc_customer->get_shipping_state() ?: $billing['state'],
            'postcode'   => $wc_customer->get_shipping_postcode() ?: $billing['postcode'],
            'country'    => $wc_customer->get_shipping_country() ?: $billing['country'],
        ];

        // Create order
        $order = wc_create_order();
        foreach (WC()->cart->get_cart() as $cart_item) {
            $product = $cart_item['data'];
            $quantity = $cart_item['quantity'];
            $variation = isset($cart_item['variation']) ? $cart_item['variation'] : [];
            $order->add_product($product, $quantity, ['variation' => $variation]);
        }

        $order->set_address($billing, 'billing');
        $order->set_address($shipping, 'shipping');
        $order->set_payment_method('payubiz');
        $order->calculate_totals();
        $order->update_status('pending');

        $order_id = $order->get_id();
        $order_key = $order->get_order_key();

        $redirect_url = wc_get_endpoint_url('order-pay', $order_id, wc_get_checkout_url()) . '?key=' . $order_key;

        wp_send_json_success(['redirect_url' => $redirect_url]);
    }
}

new PayuMiniCartBuyNow();