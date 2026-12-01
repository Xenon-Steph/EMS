<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Billing;
use Illuminate\Http\Request;

/** Abonnement de l'entreprise, réservé aux administrateurs. */
class BillingController extends Controller
{
    public function show(Request $request)
    {
        $subscription = Billing::companySubscription();

        return response()->json([
            'subscribed' => (bool) $subscription,
            'status' => $subscription?->stripe_status,
            'seats' => $subscription?->quantity,
            'ends_at' => $subscription?->ends_at,
            'active_employees' => Billing::activeEmployees(),
            'free_employee_limit' => config('billing.free_employee_limit'),
            'price_per_employee' => config('billing.display'),
            'payments_enabled' => Billing::configured(),
            'can_manage' => $request->user()->hasStripeId(),
        ]);
    }

    public function checkout(Request $request)
    {
        abort_unless(Billing::configured(), 503, 'Paiements non configurés.');

        if (Billing::companySubscription()) {
            return response()->json(['message' => "L'abonnement de l'entreprise est déjà actif."], 409);
        }

        Billing::assertPriceMatches();

        // Quantité calculée par le serveur : nombre d'employés actifs, jamais envoyé par le navigateur.
        $seats = max(1, Billing::activeEmployees());

        $checkout = $request->user()->newSubscription('default', config('billing.price_id'))
            ->quantity($seats)
            ->checkout([
                'success_url' => Billing::frontendUrl('/billing?checkout=success'),
                'cancel_url' => Billing::frontendUrl('/billing?checkout=cancel'),
                'locale' => 'fr',
                // Checkout classique (Cashier) : Managed Payments est activé par défaut sur les nouveaux comptes Stripe.
                'managed_payments' => ['enabled' => false],
            ]);

        ActivityLog::record('billing.checkout_started', null, ['seats' => $seats]);

        return response()->json(['url' => $checkout->asStripeCheckoutSession()->url]);
    }

    public function portal(Request $request)
    {
        abort_unless(Billing::configured(), 503, 'Paiements non configurés.');
        abort_unless($request->user()->hasStripeId(), 404, "Cet administrateur n'a pas d'abonnement à gérer.");

        return response()->json(['url' => $request->user()->billingPortalUrl(Billing::frontendUrl('/billing'))]);
    }
}
