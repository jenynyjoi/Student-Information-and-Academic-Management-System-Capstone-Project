<?php

namespace Tests\Feature;

use App\Mail\ContactInquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SiteContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_is_sent_to_the_system_admin_without_changing_public_contact_details(): void
    {
        Mail::fake();

        $this->post('/contact-us', [
            'name' => 'Test Parent',
            'email' => 'parent@example.com',
            'phone' => '09171234567',
            'topic' => 'Admissions & enrollment',
            'message' => 'Please send me information about enrollment.',
        ])->assertRedirect();

        Mail::assertSent(ContactInquiry::class, function (ContactInquiry $mail): bool {
            $rendered = $mail->render();

            return $mail->hasTo(config('mmsc.system.admin_email'))
                && $mail->senderEmail === 'parent@example.com'
                && $mail->topic === 'Admissions & enrollment'
                && str_contains($rendered, 'Please send me information about enrollment.');
        });

        $this->assertSame('mmsc.isdev@gmail.com', config('mmsc.system.admin_email'));
        $this->assertNotSame(config('mmsc.system.admin_email'), config('mmsc_site.contact.email'));
        $this->assertNotSame(config('mmsc.system.admin_email'), config('mmsc_site.contact.inbox'));
    }
}
