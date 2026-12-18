<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_uses_the_split_layout_with_all_fields(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('images/perkenalanweb1.webp', false)
            ->assertSee(route('login'), false);
    }

    public function test_user_can_register_from_the_new_page_and_errors_are_shown(): void
    {
        $this->post(route('register'), [
            'name' => 'Pembaca Baru', 'email' => 'baru@example.com',
            'password' => 'pendek', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->post(route('register'), [
            'name' => 'Pembaca Baru', 'email' => 'baru@example.com',
            'password' => 'rahasia-banget-1', 'password_confirmation' => 'rahasia-banget-1',
        ])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('reader', User::where('email', 'baru@example.com')->value('role'));
    }

    public function test_forgot_password_page_uses_the_split_layout_and_links_back_to_login(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee('name="email"', false)
            ->assertSee('images/perkenalanweb2.webp', false)
            ->assertSee('Kembali ke halaman masuk')
            ->assertSee('lc-back-link--on-light', false);
    }

    public function test_reset_link_can_still_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }
}
