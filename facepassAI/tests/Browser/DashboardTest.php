<?php

namespace Tests\Browser;

use App\Enums\Role;
use App\Models\EmployeProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Sprint 7 — Tests E2E : Dashboards par rôle.
 *
 * Couvre :
 *   - Dashboard administrateur : présence des KPI
 *   - Dashboard gestionnaire   : actions de gestion
 *   - Dashboard employé        : solde congés + actions rapides
 */
class DashboardTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = ['users', 'employes', 'sessions'];

    private function makeUser(Role $role): User
    {
        return User::factory()->create([
            'role'      => $role->value,
            'est_actif' => true,
            'password'  => bcrypt('password'),
        ]);
    }

    /** @test */
    public function dashboard_administrateur_affiche_kpi(): void
    {
        $admin = $this->makeUser(Role::Administrateur);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                    ->visit('/dashboard')
                    ->assertSee('Tableau de bord')
                    ->assertSee('Présents')
                    ->assertSee('Retards');
        });
    }

    /** @test */
    public function dashboard_gestionnaire_affiche_actions(): void
    {
        $gestionnaire = $this->makeUser(Role::Gestionnaire);

        $this->browse(function (Browser $browser) use ($gestionnaire) {
            $browser->loginAs($gestionnaire)
                    ->visit('/dashboard')
                    ->assertSee('Valider les absences')
                    ->assertSee('Calendrier des absences');
        });
    }

    /** @test */
    public function dashboard_employe_affiche_solde_conges(): void
    {
        $user = $this->makeUser(Role::Employe);
        EmployeProfile::factory()->create([
            'user_id'            => $user->id,
            'quota_conge_annuel' => 24,
            'conges_pris'        => 3,
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                    ->visit('/dashboard')
                    ->assertSee('Solde congés')
                    ->assertSee('21'); // 24 - 3
        });
    }

    /** @test */
    public function employe_peut_acceder_son_qr_code(): void
    {
        $user = $this->makeUser(Role::Employe);
        EmployeProfile::factory()->create(['user_id' => $user->id]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                    ->visit('/mon-qr')
                    ->assertSee('Mon QR Code de pointage');
        });
    }
}
