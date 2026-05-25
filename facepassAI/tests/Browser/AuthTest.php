<?php

namespace Tests\Browser;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Sprint 7 — Tests E2E : Authentification.
 *
 * Couvre :
 *   - Connexion réussie (admin)
 *   - Connexion échouée (mauvais mot de passe)
 *   - Déconnexion
 *   - Redirection / vers dashboard si déjà connecté
 */
class AuthTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = ['users', 'sessions'];

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name'     => 'Admin Test',
            'email'    => 'admin@facepass.test',
            'password' => bcrypt('password'),
            'role'     => Role::Administrateur->value,
            'est_actif' => true,
        ]);
    }

    /** @test */
    public function connexion_reussie_admin(): void
    {
        $admin = $this->createAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->visit('/login')
                    ->assertSee('FacePass AI')
                    ->type('email', $admin->email)
                    ->type('password', 'password')
                    ->press('Se connecter')
                    ->assertPathIs('/dashboard')
                    ->assertSee('Tableau de bord');
        });
    }

    /** @test */
    public function connexion_echouee_mauvais_mot_de_passe(): void
    {
        $admin = $this->createAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->visit('/login')
                    ->type('email', $admin->email)
                    ->type('password', 'mauvais-mdp')
                    ->press('Se connecter')
                    ->assertPathIs('/login')
                    ->assertSee('Identifiants incorrects');
        });
    }

    /** @test */
    public function deconnexion(): void
    {
        $admin = $this->createAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                    ->visit('/dashboard')
                    ->assertAuthenticated()
                    ->click('@nav-user-menu')
                    ->click('@logout-button')
                    ->assertPathIs('/');
        });
    }

    /** @test */
    public function redirection_vers_dashboard_si_connecte(): void
    {
        $admin = $this->createAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                    ->visit('/')
                    ->assertPathIs('/dashboard');
        });
    }
}
