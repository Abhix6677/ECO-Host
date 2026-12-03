<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * W3 (2026-12-03): support tickets, knowledge base, blog, status page,
 * real latency endpoint, and the currency selector.
 *
 * NOTE: these tests assume the W3 routes from /tmp/w3-routes.php have
 * been merged into routes/web.php by the coordinator.
 */
class SupportAndContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_create_a_support_ticket_with_an_email(): void
    {
        $response = $this->post(route('support.tickets.store'), [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'subject' => 'My deployment failed',
            'message' => 'The ZIP upload keeps failing at validation.',
        ]);

        $response->assertRedirect(route('support.contact'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('support_tickets', [
            'email' => 'guest@example.com',
            'subject' => 'My deployment failed',
            'status' => 'open',
            'user_id' => null,
        ]);
    }

    public function test_guest_ticket_create_requires_name_and_email(): void
    {
        $response = $this->post(route('support.tickets.store'), [
            'subject' => 'Missing contact details',
            'message' => 'No name or email given.',
        ]);

        $response->assertSessionHasErrors(['name', 'email']);
        $this->assertDatabaseCount('support_tickets', 0);
    }

    public function test_logged_in_user_can_create_a_support_ticket(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('support.tickets.store'), [
            'subject' => 'Please migrate my site',
            'message' => 'Currently hosted elsewhere, WordPress site.',
        ]);

        $ticket = SupportTicket::first();
        $this->assertNotNull($ticket);
        $response->assertRedirect(route('support.tickets.show', $ticket));
        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame($user->email, $ticket->email);
    }

    public function test_ticket_list_requires_login(): void
    {
        $response = $this->get(route('support.tickets.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_ticket_owner_can_view_and_reply_and_admin_reply_marks_it_answered(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'subject' => 'SSL not appearing',
            'message' => 'My custom domain shows no certificate.',
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $this->actingAs($user)
            ->get(route('support.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('SSL not appearing');

        $this->actingAs($admin)
            ->post(route('support.tickets.reply', $ticket), ['message' => 'DNS still needs to propagate.'])
            ->assertRedirect(route('support.tickets.show', $ticket));

        $this->assertSame('answered', $ticket->fresh()->status);
        $this->assertDatabaseHas('support_ticket_replies', [
            'ticket_id' => $ticket->id,
            'message' => 'DNS still needs to propagate.',
        ]);
    }

    public function test_ticket_detail_is_forbidden_to_other_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ticket = SupportTicket::create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
            'subject' => 'Private issue',
            'message' => 'Only the owner should see this.',
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $this->actingAs($other)
            ->get(route('support.tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_kb_index_and_article_render(): void
    {
        $this->get(route('kb.index'))
            ->assertOk()
            ->assertSee('Help centre')
            ->assertSee('Getting started with EcoHost');

        $this->get(route('kb.show', 'deploying-a-zip'))
            ->assertOk()
            ->assertSee('Deploying a website from a ZIP file')
            ->assertSee('500 MB');

        $this->get(route('kb.show', 'no-such-article'))->assertNotFound();
    }

    public function test_blog_index_and_published_post_render(): void
    {
        $post = BlogPost::create([
            'title' => 'Test Post About Hosting',
            'slug' => 'test-post-about-hosting',
            'excerpt' => 'A short excerpt.',
            'body' => "First paragraph.\n\nSecond paragraph.",
            'published_at' => now()->subDay(),
        ]);

        BlogPost::create([
            'title' => 'Draft Nobody Should See',
            'slug' => 'draft-nobody-should-see',
            'excerpt' => 'Draft.',
            'body' => 'Draft body.',
            'published_at' => null,
        ]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('Test Post About Hosting')
            ->assertDontSee('Draft Nobody Should See');

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('Test Post About Hosting')
            ->assertSee('First paragraph.');

        $this->get(route('blog.show', 'draft-nobody-should-see'))->assertNotFound();
    }

    public function test_status_page_renders_with_honest_empty_state(): void
    {
        $response = $this->get(route('status'));

        $response->assertOk();
        $response->assertSee('No nodes registered yet');
        $response->assertSee('does not record uptime history yet');
        $response->assertDontSee('All systems operational');
    }

    public function test_latency_endpoint_returns_real_measured_milliseconds(): void
    {
        $response = $this->getJson('/api/latency');

        $response->assertOk();
        $response->assertJsonPath('measured', true);
        $response->assertJsonStructure([
            'measured',
            'measured_at',
            'app_ms',
            'cluster_ms',
            'up_ms',
            'up_reachable',
            'nodes',
        ]);

        $data = $response->json();
        $this->assertIsNumeric($data['app_ms']);
        $this->assertGreaterThanOrEqual(0, $data['app_ms']);
        $this->assertIsNumeric($data['cluster_ms']);
        $this->assertGreaterThanOrEqual(0, $data['cluster_ms']);
    }

    public function test_currency_selector_stores_the_choice_in_session(): void
    {
        $response = $this->post(route('currency.set'), ['currency' => 'USD']);

        $response->assertSessionHas('currency', 'USD');

        $this->post(route('currency.set'), ['currency' => 'EUR'])
            ->assertSessionHasErrors('currency');
    }
}
