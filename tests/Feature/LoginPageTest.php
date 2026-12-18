<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_the_form_and_the_three_intro_slides(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee(route('register'), false)
            ->assertSee(route('password.request'), false);

        foreach ([1, 2, 3] as $n) {
            $response->assertSee('images/perkenalanweb'.$n.'.webp', false);
        }

        // satu penanda halaman per slide
        $response->assertSee('Tampilkan slide 1')->assertSee('Tampilkan slide 3');
    }

    public function test_login_page_links_back_to_the_catalog_with_the_triangle_back_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('lc-back-link', false)
            ->assertSee(route('catalog.index'), false);
    }

    public function test_user_can_still_log_in_and_wrong_password_shows_an_error(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
}
