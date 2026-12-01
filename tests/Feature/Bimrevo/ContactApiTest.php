<?php

namespace Tests\Feature\Bimrevo;

use App\Mail\Bimrevo\ContactReceived;
use App\Models\Bimrevo\Contact as BimrevoContact;
use App\Models\Contact as GeorevoContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/bimrevo/contacts';

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('bimrevo-contact');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jean Dupont',
            'email' => 'jean@bureau.ch',
            'company' => 'Bureau XYZ',
            'phone' => '+41 79 000 00 00',
            'message' => 'Bonjour',
        ], $overrides);
    }

    public function test_valid_submission_is_stored(): void
    {
        $this->postJson(self::URL, $this->payload())
            ->assertCreated()
            ->assertExactJson(['message' => 'Received.']);

        $this->assertDatabaseHas('bimrevo_contacts', [
            'email' => 'jean@bureau.ch',
            'status' => 'new',
            'handled_at' => null,
        ]);
    }

    public function test_team_gets_an_email_with_reply_to_the_visitor(): void
    {
        Mail::fake();
        config(['bimrevo.contact_notify_to' => 'team@bimrevo.test']);

        $this->postJson(self::URL, $this->payload())->assertCreated();

        Mail::assertSent(ContactReceived::class, function (ContactReceived $mail) {
            $mail->assertSeeInText('Bonjour');

            return $mail->hasTo('team@bimrevo.test')
                && $mail->hasReplyTo('jean@bureau.ch')
                && $mail->hasSubject('Nouveau message BIMREVO : Jean Dupont');
        });
    }

    public function test_no_email_when_no_address_is_configured(): void
    {
        Mail::fake();
        config(['bimrevo.contact_notify_to' => null]);

        $this->postJson(self::URL, $this->payload())->assertCreated();

        Mail::assertNothingSent();
    }

    public function test_no_email_for_bots(): void
    {
        Mail::fake();
        config(['bimrevo.contact_notify_to' => 'team@bimrevo.test']);

        $this->postJson(self::URL, $this->payload(['botcheck' => 'x']))->assertCreated();

        Mail::assertNothingSent();
    }

    public function test_a_failed_email_does_not_lose_the_message(): void
    {
        config(['bimrevo.contact_notify_to' => 'team@bimrevo.test']);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

        $this->postJson(self::URL, $this->payload())->assertCreated();

        $this->assertSame(1, BimrevoContact::count());
    }

    public function test_message_is_required(): void
    {
        $this->postJson(self::URL, $this->payload(['message' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        $this->postJson(self::URL, array_diff_key($this->payload(), ['message' => 1]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        $this->assertSame(0, BimrevoContact::count());
    }

    public function test_unknown_fields_such_as_plan_are_ignored(): void
    {
        $this->postJson(self::URL, $this->payload(['plan' => 'Team']))->assertCreated();

        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('bimrevo_contacts', 'plan'));
        $this->assertSame(1, BimrevoContact::count());
    }

    public function test_invalid_submissions_are_rejected_with_json_errors(): void
    {
        $this->postJson(self::URL, [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email']);

        $this->postJson(self::URL, $this->payload(['email' => 'not-an-email']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->postJson(self::URL, $this->payload(['message' => str_repeat('a', 5001)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        $this->assertSame(0, BimrevoContact::count());
    }

    public function test_honeypot_pretends_success_but_stores_nothing(): void
    {
        $this->postJson(self::URL, $this->payload(['botcheck' => '1']))->assertCreated();
        $this->assertSame(0, BimrevoContact::count());
    }

    public function test_submissions_stay_separate_from_georevo(): void
    {
        $this->postJson(self::URL, $this->payload())->assertCreated();

        $this->assertSame(1, BimrevoContact::count());
        $this->assertSame(0, GeorevoContact::count());
    }

    public function test_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::URL, $this->payload())->assertCreated();
        }

        $this->postJson(self::URL, $this->payload())->assertStatus(429);
    }

    public function test_cross_origin_preflight_is_allowed(): void
    {
        $this->call('OPTIONS', self::URL, server: [
            'HTTP_ORIGIN' => 'https://bimrevo.ch',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ])->assertSuccessful()->assertHeader('Access-Control-Allow-Origin');
    }

    public function test_no_public_admin_endpoints_exist(): void
    {
        $this->getJson(self::URL)->assertStatus(405);
        $this->getJson(self::URL.'/1')->assertNotFound();
        $this->patchJson(self::URL.'/1', ['read_at' => now()])->assertNotFound();
    }
}
