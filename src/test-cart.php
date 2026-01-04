<?php
/**
 * Test script in global namespace using GlobalCart
 */

require_once __DIR__ . '/GlobalCart.php';
require_once __DIR__ . '/GlobalHelper.php';

// Create a cart instance
$cart = new GlobalCart();

// Add some items
$cart->addItem('Apple', 1.50, 3);
$cart->addItem('Banana', 0.75, 5);

// Get total
$total = $cart->getTotal();
echo "Total: $total\n";

// Test type hints with GlobalCart
function processCart(GlobalCart $cart): float {
    return $cart->getTotal();
}

$processedTotal = processCart($cart);
echo "Processed total: $processedTotal\n";

// Test with nullable type
function maybeGetCart(?GlobalCart $cart): ?GlobalCart
{
    return $cart;
}

$maybeCart = maybeGetCart($cart);

// Test using GlobalHelper directly
$helper = new GlobalHelper();
$formatted = $helper->formatMoney(99.99);
echo "Formatted: $formatted\n";
