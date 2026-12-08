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

    /**
     * Employer KRA PIN used in iTax PAYE.zip filenames and PAYE_RET XML.
     * Override with Setting key kra_employer_pin if preferred.
     */
    'kra_employer_pin' => env('KRA_EMPLOYER_PIN', 'P051509246M'),

    /** Current P10_Return_Simplified template version string. */
    'kra_paye_template_version' => env('KRA_PAYE_TEMPLATE_VERSION', '30.0.3'),

    'kra_paye_entity_code' => env('KRA_PAYE_ENTITY_CODE', 'HOET'),
    'kra_paye_entity_type' => env('KRA_PAYE_ENTITY_TYPE', 'Head Office'),

    /** NITA levy charged per employee included in the return. */
    'kra_paye_nita_per_employee' => (float) env('KRA_PAYE_NITA_PER_EMPLOYEE', 50),

    'kra_paye_personal_relief' => (float) env('KRA_PAYE_PERSONAL_RELIEF', 2400),

    /** Sticky iTax wizard dates (dd/mm/YYYY). */
    'kra_paye_arrear_start_date' => env('KRA_PAYE_ARREAR_START_DATE', '01/11/2021'),
    'kra_paye_deposit_start_date' => env('KRA_PAYE_DEPOSIT_START_DATE'),
];
