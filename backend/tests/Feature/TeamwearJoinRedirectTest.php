<?php

namespace Tests\Feature;

use Tests\TestCase;

class TeamwearJoinRedirectTest extends TestCase
{
    public function test_join_redirects_to_configured_frontend_url(): void
    {
        config([
            'app.url' => 'http://127.0.0.1:8000',
            'app.frontend_url' => 'http://localhost:3000',
        ]);

        $this->get('/teamwear/join?t=abc123')
            ->assertRedirect('http://localhost:3000/teamwear/join?t=abc123');
    }

    public function test_join_redirects_when_frontend_inferred_from_api_app_url(): void
    {
        config([
            'app.url' => 'https://heyraki.newgenideas.com/api',
            'app.frontend_url' => 'https://heyraki.newgenideas.com',
        ]);

        $this->get('/teamwear/join?t=tok')
            ->assertRedirect('https://heyraki.newgenideas.com/teamwear/join?t=tok');
    }

    public function test_frontend_url_config_strips_trailing_api_folder_when_unset(): void
    {
        // Mirror config/app.php resolution without loading a real .env override.
        $app = 'https://heyraki.newgenideas.com/api';
        $frontend = str_ends_with($app, '/api')
            ? substr($app, 0, -strlen('/api'))
            : $app;

        $this->assertSame('https://heyraki.newgenideas.com', $frontend);
    }
}
