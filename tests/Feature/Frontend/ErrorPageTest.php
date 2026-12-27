<?php

namespace Tests\Feature\Frontend;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_page_renders_the_custom_error_view(): void
    {
        $this->get('/missing-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to home');
    }

    public function test_server_error_page_renders_without_leaking_details(): void
    {
        config(['app.debug' => false]);

        Route::get('/_test/server-error', fn () => abort(500));

        $this->get('/_test/server-error')
            ->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertDontSee('Exception');
    }
}
