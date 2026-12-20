<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Support\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicTurnstileTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'A fictional vehicle enquiry for internal testing.';

    public function test_both_forms_verify_before_saving_and_retain_text_on_failure(): void
    {
        config([
            'turnstile.enabled' => true,
            'turnstile.site_key' => 'public-fixture',
            'turnstile.secret_key' => 'private-fixture',
            'turnstile.hostname' => 'acpcautos.com',
            'mail.enquiry_to' => 'dealer@example.test',
            'mail.default' => 'array',
            'cache.default' => 'database',
        ]);

        Http::preventStrayRequests();
        Http::fake([Turnstile::VERIFY_URL => function ($request) {
            [$action, $token] = explode(':', $request['response'], 2);
            $this->assertSame('private-fixture', $request['secret']);
            $this->assertArrayNotHasKey('remoteip', $request->data());
            return Http::response(match ($token) {
                'wrong-host' => ['success' => true, 'hostname' => 'wrong.example.test', 'action' => $action],
                'wrong-action' => ['success' => true, 'hostname' => 'acpcautos.com', 'action' => 'other'],
                'expired' => ['success' => false, 'error-codes' => ['timeout-or-duplicate']],
                'malformed' => 'not JSON',
                default => ['success' => true, 'hostname' => 'acpcautos.com', 'action' => $action],
            });
        }]);
        foreach ($this->forms() as [$page, $post, $action]) {
            $this->get($page)->assertOk()
                ->assertSee('data-action="'.$action.'"', false)
                ->assertSee('data-size="compact"', false)
                ->assertSee('data-appearance="always"', false)
                ->assertDontSee('private-fixture')
                ->assertDontSee('Unsolicited sales and marketing');

            $values = ['name' => 'Fixture Customer', 'email' => 'customer@example.test', 'phone' => '', 'message' => self::MESSAGE];
            $before = \App\Models\Enquiry::count();
            $this->from($page)->post($post, $values)->assertRedirect()
                ->assertSessionHasErrors('turnstile')->assertSessionHasInput('message', self::MESSAGE);
            $this->assertDatabaseCount('enquiries', $before);
            foreach (['wrong-host', 'wrong-action', 'expired', 'malformed'] as $token) {
                $this->from($page)->post($post, $values + ['cf-turnstile-response' => $action.':'.$token])
                    ->assertSessionHasErrors('turnstile')->assertSessionHasInput('message', self::MESSAGE);
                $this->assertDatabaseCount('enquiries', $before);
                $this->assertNull(session()->getOldInput('cf-turnstile-response'));
            }
            $transport = Mail::mailer()->getSymfonyTransport();
            $sent = $transport->messages()->count();
            $payload = $values + ['cf-turnstile-response' => $action.':valid'];
            $this->from($page)->post($post, $payload)->assertSessionHas('success');
            $this->from($page)->post($post, $payload)->assertSessionHasErrors('turnstile');
            $this->assertDatabaseCount('enquiries', $before + 1);
            $this->assertCount($sent + 1, $transport->messages());
        }
        $this->get(route('terms'))->assertSee('Unsolicited sales and marketing');
        $this->get(route('privacy'))->assertSee('Cloudflare Turnstile');
        $this->get('/')->assertDontSee('challenges.cloudflare.com');
    }

    public function test_feature_off_has_no_widget_and_preserves_normal_submission(): void
    {
        config(['turnstile.enabled' => false, 'mail.default' => 'array', 'mail.enquiry_to' => 'dealer@example.test']);
        Http::fake();
        foreach ($this->forms() as [$page, $post]) {
            $this->get($page)->assertOk()->assertDontSee('challenges.cloudflare.com');
            $this->from($page)->post($post, ['name' => 'Fixture', 'email' => 'customer@example.test', 'phone' => '', 'message' => self::MESSAGE])
                ->assertSessionHas('success');
        }
        $this->assertDatabaseCount('enquiries', 2);
        Http::assertNothingSent();
        $this->get(route('privacy'))->assertDontSee('Cloudflare Turnstile');
    }

    private function forms(): array
    {
        $car = Car::forceCreate(['title' => 'Fixture Berlingo', 'make' => 'Citroen', 'model' => 'Berlingo', 'slug' => 'fixture-berlingo', 'year' => 2020, 'price' => 10000, 'mileage' => 20000]);
        return [
            [route('contact'), route('contact.submit'), 'contact'],
            [route('cars.show', $car->slug), route('enquiries.store', $car->slug), 'vehicle_enquiry'],
        ];
    }
}
