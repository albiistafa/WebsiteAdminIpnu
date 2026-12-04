<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class InterfaceAccessibilityTest extends TestCase
{
    public function test_field_feedback_has_a_stable_target_for_hint_and_error(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['email' => 'Periksa alamat email.']));
        view()->share('errors', $errors);
        $html = Blade::render('<x-form-field name="email" label="Email" hint="Gunakan email akun."><input id="email" aria-describedby="email-feedback" aria-invalid="true"></x-form-field>', compact('errors'));

        $this->assertStringContainsString('for="email"', $html);
        $this->assertStringContainsString('id="email-feedback"', $html);
        $this->assertStringContainsString('Gunakan email akun.', $html);
        $this->assertStringContainsString('Periksa alamat email.', $html);
    }

    public function test_registration_preserves_input_and_connects_validation_feedback(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['email' => 'Periksa alamat email.']));
        $this->withSession(['_old_input' => ['email' => 'invalid-email']]);
        request()->setLaravelSession(session()->driver());
        view()->share('errors', $errors);
        $html = view('auth.register', ['organizations' => collect()])->render();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $input = $xpath->query('//input[@id="email"]')->item(0);
        $this->assertSame('invalid-email', $input->getAttribute('value'));
        $this->assertSame('true', $input->getAttribute('aria-invalid'));
        $feedback = $xpath->query('//*[@id="'.$input->getAttribute('aria-describedby').'"]');
        $this->assertSame(1, $feedback->length);
        $this->assertNotEmpty(trim($feedback->item(0)->textContent));
    }
}
