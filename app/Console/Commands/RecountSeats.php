<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Org;
use App\Models\OrgSeatUsage;
use Illuminate\Console\Command;

/**
 * Recompte le nombre de sièges (§3.8) : seats_used = comptes ACTIFS distincts dans la fenêtre.
 * Écrit par le rôle app (accès légitime à accounts) dans org_seat_usage, LU par la console admin
 * via le rôle dashboard → l'admin voit un compte honnête sans jamais lire accounts. Plafond SOUPLE.
 */
class RecountSeats extends Command
{
    protected $signature = 'emolynx:recount-seats';

    protected $description = 'Recompte les sièges actifs par organisation (compteur honnête)';

    public function handle(): int
    {
        Org::query()->each(function (Org $org) {
            $since = now()->subDays($org->active_window_days)->toDateString();

            $used = Account::where('org_id', $org->id)
                ->where('status', 'active')
                ->whereNotNull('last_active_on')
                ->where('last_active_on', '>=', $since)
                ->count();

            OrgSeatUsage::updateOrCreate(
                ['org_id' => $org->id],
                ['as_of' => now()->toDateString(), 'seats_used' => $used, 'licensed_seats' => $org->licensed_seats],
            );
        });

        $this->info('Sièges recomptés.');

        return self::SUCCESS;
    }
}
