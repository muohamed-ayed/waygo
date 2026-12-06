<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A press on a slow connection must not send the same request twice. Both money-shaped
 * forms lock their button on the first submit and say the request is in flight.
 */
class SubmitGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_button_locks_on_the_first_submit(): void
    {
        $this->get('/login/phone')
            ->assertOk()
            ->assertSee('بندخل...', false)
            ->assertSee('button.disabled = true', false);
    }
}
