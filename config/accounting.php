<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Posting rules
    |--------------------------------------------------------------------------
    |
    | Each rule maps a business event to the account codes of the default
    | chart of accounts. Account codes are per company; PostingService
    | resolves them through Account::where('code', ...).
    |
    */
    'posting' => [
        'invoice' => [
            'debit' => ['customer_receivable' => '1101'],
            'credit' => ['service_revenue' => '4001', 'part_revenue' => '4002', 'output_vat' => '2101'],
        ],
        'payment' => [
            'debit' => ['cash' => '1001', 'bank' => '1002'],
            'credit' => ['customer_receivable' => '1101'],
        ],
        'expense' => [
            'debit' => ['expense' => '5001', 'input_vat' => '1301'],
            'credit' => ['cash' => '1001', 'bank' => '1002', 'supplier_payable' => '2102'],
        ],
        'stock' => [
            'debit' => ['cost_of_sales' => '5002'],
            'credit' => ['inventory' => '1201'],
        ],
    ],

    'chart' => [
        ['code' => '1001', 'name' => 'Cash', 'account_type' => 'ASSET', 'normal_balance' => 'DEBIT'],
        ['code' => '1002', 'name' => 'Bank', 'account_type' => 'ASSET', 'normal_balance' => 'DEBIT'],
        ['code' => '1101', 'name' => 'Customer Receivables', 'account_type' => 'ASSET', 'normal_balance' => 'DEBIT'],
        ['code' => '1201', 'name' => 'Inventory', 'account_type' => 'ASSET', 'normal_balance' => 'DEBIT'],
        ['code' => '1301', 'name' => 'Input VAT', 'account_type' => 'ASSET', 'normal_balance' => 'DEBIT'],
        ['code' => '2101', 'name' => 'Output VAT', 'account_type' => 'LIABILITY', 'normal_balance' => 'CREDIT'],
        ['code' => '2102', 'name' => 'Supplier Payables', 'account_type' => 'LIABILITY', 'normal_balance' => 'CREDIT'],
        ['code' => '4001', 'name' => 'Service Revenue', 'account_type' => 'REVENUE', 'normal_balance' => 'CREDIT'],
        ['code' => '4002', 'name' => 'Parts Revenue', 'account_type' => 'REVENUE', 'normal_balance' => 'CREDIT'],
        ['code' => '5001', 'name' => 'Operating Expenses', 'account_type' => 'EXPENSE', 'normal_balance' => 'DEBIT'],
        ['code' => '5002', 'name' => 'Cost of Sales', 'account_type' => 'EXPENSE', 'normal_balance' => 'DEBIT'],
    ],

    'default_fiscal_year_start_month' => 1,
];
