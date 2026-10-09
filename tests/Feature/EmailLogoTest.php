<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Tests\TestCase;

class EmailLogoTest extends TestCase
{
    public function test_admission_email_uses_a_public_logo_url_without_a_logo_attachment(): void
    {
        $mail = new AdmissionNotice(
            subjectLine: 'Admission update',
            heading: 'Application received',
            greeting: 'Dear Applicant,',
        );

        $html = $mail->render();

        $this->assertStringContainsString(asset('images/messiah-logo-email.png'), $html);
        $this->assertStringNotContainsString('cid:', $html);
        $this->assertSame([], $mail->attachments());
    }

    public function test_password_reset_email_uses_a_public_logo_url_without_a_logo_attachment(): void
    {
        $user = new User([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $mail = (new ResetPasswordNotification('reset-token'))->toMail($user);
        $html = $mail->render();

        $this->assertStringContainsString(asset('images/messiah-logo-email.png'), $html);
        $this->assertStringNotContainsString('cid:', $html);
        $this->assertSame([], $mail->attachments);
    }
}
