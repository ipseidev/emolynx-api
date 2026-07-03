<?php

namespace App\Console\Commands;

use App\Models\JoinCode;
use App\Models\Org;
use App\Models\OrgAdmin;
use App\Models\OrgSeatUsage;
use App\Models\Structure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Provisioning Ops-assisté (§3.8, décision V1 : pas de self-serve). Crée une org + sa structure par
 * défaut + le 1er org-admin (invité) + un code de join/poster + la ligne de sièges. Aucun utilisateur
 * final n'est jamais créé. Imprime le code + le token d'invitation.
 */
class ProvisionOrg extends Command
{
    protected $signature = 'emolynx:provision-org {legalName} {adminEmail} {--seats=0} {--headcount=}';

    protected $description = 'Provisionne une organisation (Ops) : org + structure + 1er admin + code de join';

    public function handle(): int
    {
        $result = DB::transaction(function () {
            $org = Org::create([
                'legal_name' => $this->argument('legalName'),
                'billing_email' => $this->argument('adminEmail'),
                'licensed_seats' => (int) $this->option('seats'),
                'plan' => 'trial',
                'declared_headcount' => $this->option('headcount') !== null ? (int) $this->option('headcount') : null,
            ]);

            $structure = Structure::create(['org_id' => $org->id, 'display_name' => $this->argument('legalName')]);

            $inviteToken = Str::random(48);
            OrgAdmin::create([
                'org_id' => $org->id,
                'email' => $this->argument('adminEmail'),
                'role' => 'owner',
                'status' => 'invited',
            ])->forceFill([
                'invite_token_hash' => hash('sha256', $inviteToken),
                'invite_expires_at' => now()->addDays(7),
            ])->save();

            $code = JoinCode::generateUniqueCode();
            JoinCode::create([
                'org_id' => $org->id,
                'structure_id' => $structure->id,
                'code' => $code,
                'label' => 'Poster principal',
            ]);

            OrgSeatUsage::create([
                'org_id' => $org->id,
                'as_of' => now()->toDateString(),
                'seats_used' => 0,
                'licensed_seats' => $org->licensed_seats,
            ]);

            return ['org' => $org, 'code' => $code, 'invite' => $inviteToken];
        });

        $this->info("Organisation provisionnée : {$result['org']->id}");
        $this->line("  Code de join (poster) : <fg=green>{$result['code']}</>");
        $this->line("  Token d'invitation admin (7 j) : {$result['invite']}");
        $this->line('  → transmettre le code/poster à la structure ; l\'admin définit son mot de passe via l\'invitation.');

        return self::SUCCESS;
    }
}
