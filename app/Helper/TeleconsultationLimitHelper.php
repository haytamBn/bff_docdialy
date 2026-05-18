<?php

namespace App\Helper;

use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use Carbon\Carbon;
class TeleconsultationLimitHelper
{
    /**
     * Vérifie si le cabinet dispose d’un solde suffisant
     * pour consommer la durée du type de RDV
     */
    public static function canConsume(int $requiredMinutes): bool
    {
        $cabinet = Cabinet::firstWhere('tenant_id', tenant('id'));

        if (!$cabinet || $requiredMinutes <= 0) {
            return false;
        }

        $packLimit = 0;
        $consumption = 0;
        $currentTimestamp = Carbon::now()->timestamp;

        // Subscription active
        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $currentTimestamp],
            ['end_date', '>', $currentTimestamp],
        ]);

        if (!$subscription) {
            return false;
        }

        // Minutes déjà consommées
        $consumption += $subscription->nbr_minutes_teleconsultation;

        // Limite via l’offre
        $offer = Offer::find($subscription->offer_id);
        if ($offer) {
            $packLimit += $offer->nbr_minutes_teleconsultation;
        }

        // Packs additionnels TELECONSULTATION
        $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
        ])->get();

        foreach ($subscriptionPacks as $subscriptionPack) {
            if (
                $subscriptionPack->pack &&
                $subscriptionPack->pack->packObject &&
                $subscriptionPack->pack->packObject->object === 'TELECONSULTATION'
            ) {
                $consumption += $subscriptionPack->pack_limit;
                $packLimit += $subscriptionPack->pack->pack_limit;
            }
        }

        // Minutes restantes
        $remainingMinutes = $packLimit - $consumption;

        // Vérification avec la durée du type de RDV
        return $remainingMinutes >= $requiredMinutes;
    }

}