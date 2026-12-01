<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guests_are_redirected_from_the_root_url_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
