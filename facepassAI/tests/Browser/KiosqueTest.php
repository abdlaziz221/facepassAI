<?php

namespace Tests\Browser;

use App\Enums\Role;
use App\Models\EmployeProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Sprint 7 — Tests E2E : Kiosque de pointage.
 *
 * Couvre :
 *   - Page kiosque caméra accessible sans auth
 *   - Kiosque QR : token invalide → erreur JSON
 *   - Kiosque QR : token valide → pointage créé
 */
class KiosqueTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = ['users', 'employes', 'pointages', 'sessions'];

    /** @test */
    public function kiosque_camera_accessible_sans_connexion(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/pointer')
                    ->assertSee('FacePass AI')
                    ->assertSee('Pointage biométrique');
        });
    }

    /** @test */
    public function kiosque_qr_accessible_sans_connexion(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/pointer/qr')
                    ->assertSee('Pointage QR Code');
        });
    }

    /** @test */
    public function kiosque_qr_token_invalide_affiche_erreur(): void
    {
        $this->browse(function (Browser $browser) {
            $fakeToken = (string) Str::uuid();
            $browser->visit('/pointer/qr?token=' . $fakeToken)
                    // Le JS auto-submit déclenche la requête, affiche l'erreur
                    ->pause(1500)
                    ->assertSee('QR code invalide');
        });
    }

    /** @test */
    public function kiosque_qr_token_valide_pointe_employe(): void
    {
        $user = User::factory()->create([
            'role'      => Role::Employe->value,
            'est_actif' => true,
        ]);
        $token = (string) Str::uuid();
        EmployeProfile::factory()->create([
            'user_id'  => $user->id,
            'qr_token' => $token,
        ]);

        $this->browse(function (Browser $browser) use ($token, $user) {
            $browser->visit('/pointer/qr?token=' . $token)
                    ->pause(2000)
                    ->assertSee('Arrivée'); // ou 'Départ' selon l'heure
        });
    }
}
