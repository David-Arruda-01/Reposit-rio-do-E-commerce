<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class WhatsAppChatLinkTest extends TestCase
{
    public function test_it_renders_a_whatsapp_link_with_a_brazilian_country_code(): void
    {
        $html = Blade::render(
            '<x-whatsapp-chat-link :phone="$phone" :message="$message" label="Conversar com o vendedor" />',
            [
                'phone' => '(63) 98121-5032',
                'message' => 'Olá! Pedido #42',
            ],
        );

        $this->assertStringContainsString('https://wa.me/5563981215032?text=', $html);
        $this->assertStringContainsString('Conversar com o vendedor', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_it_hides_the_chat_link_when_the_phone_is_missing_or_invalid(): void
    {
        $html = Blade::render(
            '<x-whatsapp-chat-link :phone="$phone" message="Olá" label="Conversar com o vendedor" />',
            ['phone' => 'telefone inválido'],
        );

        $this->assertStringNotContainsString('wa.me', $html);
        $this->assertStringNotContainsString('Conversar com o vendedor', $html);
    }
}
