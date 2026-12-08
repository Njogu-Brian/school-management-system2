<?php

return [
    /**
     * Absolute path to the official I&M Bank salary upload template (.xls).
     * Must include Template + Bank List sheets, named ranges, and dropdowns.
     */
    'imbank_template_path' => env(
        'IMBANK_SALARY_UPLOAD_TEMPLATE_PATH',
        resource_path('templates/imbank-salary-template.xls'),
    ),

    /** School I&M account debited for the salary batch (template cell D3). */
    'imbank_debit_account' => env('IMBANK_SALARY_DEBIT_ACCOUNT', '03604799316350'),

    /** Company To Pay | Beneficiary To Pay (template cell D5). */
    'imbank_charges_payer' => env('IMBANK_SALARY_CHARGES_PAYER', 'Company To Pay'),

    /** Optional account used when Beneficiary To Pay is selected (D6). */
    'imbank_charges_account' => env('IMBANK_SALARY_CHARGES_ACCOUNT', ''),

    'imbank_currency' => env('IMBANK_SALARY_CURRENCY', 'KES'),
];
