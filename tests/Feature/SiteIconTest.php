<?php

namespace Tests\Feature;

use Tests\TestCase;

class SiteIconTest extends TestCase
{
    public function test_public_pages_link_the_school_icons_and_files_exist(): void
    {
        $this->get('/login')->assertOk()->assertSee('favicon.ico', false)->assertSee('apple-touch-icon.png', false);

        foreach (['favicon.ico', 'favicon-32.png', 'icon-192.png', 'apple-touch-icon.png'] as $file) {
            $this->assertGreaterThan(0, filesize(public_path($file)), $file);
        }
    }
}
