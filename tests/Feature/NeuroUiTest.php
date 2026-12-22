<?php

namespace Tests\Feature;

use Tests\TestCase;

class NeuroUiTest extends TestCase
{
    public function test_activity_strip_identifies_current_step_and_sound_control(): void
    {
        $markup = view('partials.activity-steps', ['step' => 2])->render();
        $this->assertStringContainsString('aria-current="step"', $markup);
        $this->assertSame(1, substr_count($markup, 'aria-current="step"'));
        $this->assertStringContainsString('is-current', $markup);
        $this->assertStringContainsString('Huruf', $markup);
        $this->assertStringContainsString('data-ui-sound', $markup);
        $this->assertStringContainsString('aria-pressed="false"', $markup);
        $this->assertStringNotContainsString('data-ui-sound', view('partials.activity-steps', ['step' => 3])->render());
    }

    public function test_error_pages_render_without_player_data(): void
    {
        foreach ([403, 404, 419, 500] as $code) {
            $markup = view('errors.'.$code)->render();
            $this->assertStringContainsString('Neuro-Puzzle / '.$code, $markup);
            $this->assertStringContainsString('Kembali ke beranda', $markup);
            $this->assertStringNotContainsString('token_hash', $markup);
        }
    }
}
