<?php

namespace Tests\Feature\DesignSystem;

use Tests\TestCase;

class DatePickerTest extends TestCase
{
    public function test_range_uses_native_named_dates_with_independent_labels_and_validation(): void
    {
        $datePicker = $this->blade(
            '<x-ui.date-picker variant="range" id="period" label="Activity period" name="from" end-name="to" value="2026-11-01" end-value="2026-11-04" end-error="Check the end date" />'
        );

        $datePicker
            ->assertSee('Activity period')
            ->assertSee('for="period"', false)
            ->assertSee('for="period-end"', false)
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false)
            ->assertSee('type="date"', false)
            ->assertSee('value="2026-11-04"', false)
            ->assertSee('aria-describedby="period-end-error"', false)
            ->assertSee('Check the end date');
    }

    public function test_single_date_time_preserves_the_native_wall_clock_value(): void
    {
        $this->blade('<x-ui.date-picker mode="datetime-local" id="starts" name="starts" label="Starts at" value="2026-11-04T09:30" form="schedule" required />')
            ->assertSee('type="datetime-local"', false)
            ->assertSee('value="2026-11-04T09:30"', false)
            ->assertSee('form="schedule"', false)
            ->assertSee('required')
            ->assertSee('data-ui-date-launch', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('id="starts-picker-dialog"', false)
            ->assertSee('popovertarget="starts-picker-dialog"', false)
            ->assertSee('popover="auto"', false)
            ->assertDontSee('aria-modal="true"', false)
            ->assertSee('type="time"', false)
            ->assertSee('data-ui-date-time', false)
            ->assertSee('data-ui-time-inline', false)
            ->assertDontSee('data-ui-time-trigger', false);
    }

    public function test_disabled_date_keeps_the_native_disabled_field_without_extra_trigger(): void
    {
        $this->blade('<x-ui.date-picker id="date" name="date" label="Date" disabled />')
            ->assertSee('disabled')
            ->assertDontSee('data-ui-date-launch', false);
    }

    public function test_date_time_seconds_enable_one_second_precision_without_owning_a_time_zone(): void
    {
        $this->blade(<<<'BLADE'
            <x-ui.date-picker mode="datetime-local" id="starts" name="starts" label="Starts at"
                value="2026-11-04T09:30:15" form="schedule" seconds />
            BLADE)
            ->assertSee('name="starts" value="2026-11-04T09:30:15"', false)
            ->assertSee('step="1"', false)
            ->assertDontSee('name="starts_zone"', false);
    }

    public function test_time_picker_renders_the_native_control_with_optional_seconds(): void
    {
        $this->blade('<x-ui.time-picker id="starts-time" name="starts_time" seconds value="09:30:15" />')
            ->assertSee('type="time"', false)
            ->assertSee('name="starts_time"', false)
            ->assertSee('value="09:30:15"', false);

        $this->blade('<x-ui.time-picker id="ends-time" name="ends_time" value="09:30" />')
            ->assertSee('id="ends-time-time-trigger"', false)
            ->assertSee('name="ends_time"', false);
    }
}
