<?php

/*
 * Cart: __('webshop::cart.*'). The Hungarian file (../hu/) is the source; missing keys fall back to it.
 */
return [
    'dropdown' => [
        'empty' => 'Your cart is currently empty.',
        'total' => 'Total:',
        'checkout' => 'Checkout',
        'quote' => 'Request a quote',
        'view_cart' => 'View cart',
    ],

    'page' => [
        'title' => 'Cart',
        'empty' => 'Your cart is currently empty.',
        'continue' => 'Continue shopping',
    ],

    'messages' => [
        'added' => 'The product has been added to your cart.',
        'out_of_stock' => 'There is no more of this product in stock at the moment.',
        'added_partial' => '{1} Due to limited stock, only :count item was added to your cart.|[2,*] Due to limited stock, only :count items were added to your cart.',
        'update_partial' => 'Due to limited stock, the quantity can be set to :count at most.',
    ],

    'reorder' => [
        'partial' => ':name (:added / :quantity pcs)',
    ],

    'line_fields' => [
        'required' => 'Please fill in: :field.',
        'required_checkbox' => 'Please tick: :field.',
        'invalid_option' => 'Please choose one of the listed options: :field.',
        'too_long' => ':field: at most :max characters.',
        'choose_on_product_page' => 'Please set the details for this product on its product page.',
    ],
];
