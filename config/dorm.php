<?php

return [
    // Invoices are due on this day of the billed month.
    'due_day' => 10,

    // Metered utilities billed on top of rent: key => label, unit, rate per unit (PHP).
    'utilities' => [
        'water' => ['label' => 'Water', 'unit' => 'm3', 'rate' => '35.00'],
        'electricity' => ['label' => 'Electricity', 'unit' => 'kWh', 'rate' => '12.50'],
    ],

    // Late fee on an overdue balance: fraction per day, capped at a fraction of the balance.
    'late_fee' => ['daily_rate' => 0.005, 'cap_rate' => 0.10],

    'room_types' => ['single' => 'Single', 'double' => 'Double', 'quad' => 'Quad', 'bunk' => 'Bunk'],
];
