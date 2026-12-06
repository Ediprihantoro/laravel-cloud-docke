<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Halaman utama mengarahkan ke daftar catatan.
     */
    public function test_root_redirects_to_notes(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/notes');
    }
}
