<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 13 Des 2026: umpan balik UI konsolidasi.
 * - Flash message dirender sebagai toast melayang (fixed), bukan banner in-flow.
 * - Sukses auto-dismiss (x-init setTimeout), error tidak.
 * - GET /admin/login dialihkan ke /login (satu pintu login).
 */
class UiFeedbackConsolidationTest extends TestCase
{
    use RefreshDatabase;
    public function test_flash_sukses_dirender_sebagai_toast_melayang_dengan_auto_dismiss(): void
    {
        $this->withSession(['success' => 'Berhasil logout.'])
            ->get('/faq')
            ->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('fixed z-[70]', false)
            ->assertSee('setTimeout', false)
            ->assertSee('Berhasil logout.')
            ->assertDontSee('bg-emerald-50 border border-emerald-300', false);
    }

    public function test_flash_error_dirender_sebagai_toast_tanpa_auto_dismiss(): void
    {
        $this->withSession(['error' => 'Contoh pesan error.'])
            ->get('/faq')
            ->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('bg-rose-700', false)
            ->assertSee('Contoh pesan error.')
            ->assertDontSee('setTimeout', false);
    }

    public function test_admin_login_get_dialihkan_ke_login_umum(): void
    {
        $this->get('/admin/login')->assertRedirect('/login');
    }
}
