<?php

namespace Tests\Feature;

use App\Models\TerminalSession;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UploadIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_user_cannot_download_terminal_session_file(): void
    {
        $owner = $this->createPaidUser();
        $other = $this->createPaidUser();

        $session = TerminalSession::create([
            'user_id' => $owner->id,
            'name' => 'Owner Session',
            'mode' => 'normal',
            'status' => 'active',
            'working_directory' => '~',
        ]);

        $response = $this->actingAs($other)->get(
            route('terminal.sessions.files.download', $session).'?path=notes.txt'
        );

        $response->assertStatus(403);
    }

    public function test_other_user_cannot_view_website_page(): void
    {
        $owner = $this->createPaidUser();
        $other = $this->createPaidUser();

        $website = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $owner->id,
            'name' => 'Owner Site',
            'slug' => 'owner-site-'.Str::random(6),
            'original_filename' => 'site.zip',
            'storage_path' => 'websites/test.zip',
        ]);

        $response = $this->actingAs($other)->get(route('websites.show', $website));

        $response->assertStatus(403);
    }
}
