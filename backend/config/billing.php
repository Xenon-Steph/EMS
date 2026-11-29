<?php

return [
    // Identifiant du prix Stripe "par employé et par mois" (price_...). Jamais envoyé par le navigateur.
    'price_id' => env('STRIPE_PRICE_SEAT'),
    // Tarif attendu par employé, comparé au prix réel chez Stripe avant chaque paiement (centimes).
    'display' => ['amount' => 300, 'currency' => 'eur', 'interval' => 'month'],
    // Nombre d'employés actifs autorisés sans abonnement.
    'free_employee_limit' => (int) env('EMS_FREE_EMPLOYEE_LIMIT', 5),
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
];
