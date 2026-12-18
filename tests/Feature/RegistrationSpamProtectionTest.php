<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Bots were posting spam links in the name field with a victim's address, so
 * the site mailed their link out in the confirmation email. Nothing from such
 * a submission may be stored or mailed.
 */
class RegistrationSpamProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Page::create(['title' => 'Registration Form', 'permalink' => 'registration-form']);
        config(['spam.enabled' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(array $fields = [], int $renderedSecondsAgo = 30): array
    {
        return array_merge([
            'fullName'    => 'Test Delegate',
            'email'       => 'delegate@example.com',
            'phone'       => '+977 980-0000000',
            'designation' => 'Consultant/Faculty',
            'workplace'   => 'Test Hospital',
            'nationality' => 'Nepali',
            'naomsMember' => 'Yes',
            'regFor'      => 'Conference',
            'category'    => 'NAOMS Member',
            'website'     => '',
            '_form_ts'    => Crypt::encryptString((string) (time() - $renderedSecondsAgo)),
        ], $fields);
    }

    private function assertRejected($response): void
    {
        $response->assertRedirect()->assertSessionHasErrors();
        $this->assertSame(0, Registration::count());
        Mail::assertNothingSent();
    }

    public function test_the_form_renders_the_trap_fields(): void
    {
        $this->get(route('registration.form'))
            ->assertOk()
            ->assertSee('name="website"', false)
            ->assertSee('name="_form_ts"', false);
    }

    public function test_a_genuine_submission_still_goes_through(): void
    {
        $this->post(route('registration.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Registration::count());
    }

    public function test_a_unicode_name_is_accepted(): void
    {
        $this->post(route('registration.store'), $this->payload(['fullName' => "राम बहादुर O'Neil-Shrestha Jr."]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Registration::count());
    }

    public function test_a_filled_honeypot_is_rejected(): void
    {
        $this->assertRejected($this->post(route('registration.store'), $this->payload(['website' => 'http://spam.example'])));
    }

    public function test_a_post_without_loading_the_form_is_rejected(): void
    {
        $payload = $this->payload();
        unset($payload['_form_ts']);

        $this->assertRejected($this->post(route('registration.store'), $payload));
    }

    public function test_a_forged_timestamp_is_rejected(): void
    {
        $this->assertRejected($this->post(route('registration.store'), $this->payload(['_form_ts' => (string) time()])));
    }

    public function test_an_instant_submission_is_rejected(): void
    {
        $this->assertRejected($this->post(route('registration.store'), $this->payload([], renderedSecondsAgo: 0)));
    }

    public function test_a_link_in_the_name_is_rejected(): void
    {
        foreach (['Win $500 https://spam.example', 'Visit www.spam.example', 'cheap-pills.com offer', '<a href=x>hi</a>'] as $name) {
            $this->assertRejected($this->post(route('registration.store'), $this->payload(['fullName' => $name])));
        }
    }

    public function test_a_link_in_workplace_or_notes_is_rejected(): void
    {
        $this->assertRejected($this->post(route('registration.store'), $this->payload(['workplace' => 'see https://spam.example'])));
        $this->assertRejected($this->post(route('registration.store'), $this->payload(['others' => 'Contact me on t.me/spammer'])));
    }
}
