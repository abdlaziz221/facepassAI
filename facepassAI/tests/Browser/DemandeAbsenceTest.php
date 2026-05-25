<?php

namespace Tests\Browser;

use App\Enums\Role;
use App\Models\DemandeAbsence;
use App\Models\EmployeProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Sprint 7 — Tests E2E : Demandes d'absence.
 *
 * Couvre :
 *   - Employé soumet une demande → message de succès
 *   - Gestionnaire valide une demande → statut changé
 *   - Calendrier des absences accessible
 */
class DemandeAbsenceTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = [
        'users', 'employes', 'demandes_absence',
        'notifications', 'sessions',
    ];

    private function makeEmploye(): array
    {
        $user = User::factory()->create([
            'role'      => Role::Employe->value,
            'est_actif' => true,
            'password'  => bcrypt('password'),
        ]);
        $profile = EmployeProfile::factory()->create(['user_id' => $user->id]);

        return [$user, $profile];
    }

    private function makeGestionnaire(): User
    {
        return User::factory()->create([
            'role'      => Role::Gestionnaire->value,
            'est_actif' => true,
            'password'  => bcrypt('password'),
        ]);
    }

    /** @test */
    public function employe_peut_soumettre_une_demande(): void
    {
        [$user, $profile] = $this->makeEmploye();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                    ->visit('/demandes-absence/create')
                    ->assertSee('Demande d\'absence')
                    ->type('date_debut', Carbon::today()->addDays(7)->format('Y-m-d'))
                    ->type('date_fin',   Carbon::today()->addDays(9)->format('Y-m-d'))
                    ->type('motif', 'Congés annuels test E2E')
                    ->press('Soumettre la demande')
                    ->assertPathIs('/dashboard')
                    ->assertSee('bien été enregistrée');
        });
    }

    /** @test */
    public function gestionnaire_peut_valider_une_demande(): void
    {
        [$user, $profile] = $this->makeEmploye();
        $gestionnaire = $this->makeGestionnaire();

        $demande = DemandeAbsence::create([
            'employe_id'  => $profile->id,
            'date_debut'  => Carbon::today()->addDays(5)->toDateString(),
            'date_fin'    => Carbon::today()->addDays(7)->toDateString(),
            'motif'       => 'Demande test gestionnaire',
            'statut'      => DemandeAbsence::STATUT_EN_ATTENTE,
        ]);

        $this->browse(function (Browser $browser) use ($gestionnaire, $demande, $profile) {
            $browser->loginAs($gestionnaire)
                    ->visit('/demandes-absence')
                    ->assertSee('En attente')
                    ->click('@valider-' . $demande->id)
                    ->on('/demandes-absence/' . $demande->id)
                    ->press('Valider')
                    ->assertSee('a été validée');
        });

        $this->assertEquals(
            DemandeAbsence::STATUT_VALIDEE,
            $demande->fresh()->statut
        );
    }

    /** @test */
    public function calendrier_absences_accessible_au_gestionnaire(): void
    {
        $gestionnaire = $this->makeGestionnaire();

        $this->browse(function (Browser $browser) use ($gestionnaire) {
            $browser->loginAs($gestionnaire)
                    ->visit('/calendrier-absences')
                    ->assertSee('Calendrier des absences');
        });
    }
}
