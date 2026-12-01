<?php

namespace App\Services;

use App\Enums\DelayTier;
use App\Models\Shipment;
use Illuminate\Support\Carbon;

/**
 * Deterministic ETA / delay calculation. All thresholds live in
 * config/cargotrace.php and can be overridden from .env.
 *
 * Rules (per project brief):
 *  - compare effective arrival (actual > estimated > now) with expected arrival
 *  - 0..medium_hours late  => LOW
 *  - ..high_hours late      => MEDIUM
 *  - later than high_hours  => HIGH
 */
class EtaService
{
    public function analyze(Shipment $shipment): array
    {
        $expected = $shipment->expected_arrival;
        $reference = $shipment->actual_arrival ?? $shipment->estimated_arrival;

        // For undelivered shipments without an ETA we still want to surface
        // overdue risk, so "now" becomes the provisional arrival reference.
        if ($reference === null && $shipment->current_status->value !== 'DELIVERED') {
            $reference = now();
        }

        if ($expected === null || $reference === null) {
            return $this->unknown($expected, $reference);
        }

        $delayHours = round(($reference->getTimestamp() - $expected->getTimestamp()) / 3600, 1);
        $tier = $this->tierFor($delayHours);
        $medium = (float) config('cargotrace.delay.medium_hours');
        $high = (float) config('cargotrace.delay.high_hours');
        $onTimeThreshold = (float) config('cargotrace.delay.ontime_threshold_hours');

        return [
            'expected_arrival' => $expected,
            'eta' => $reference,
            'has_eta' => $shipment->estimated_arrival !== null || $shipment->actual_arrival !== null,
            'delayed' => $delayHours > 0,
            'delay_hours' => $delayHours,
            'tier' => $tier,
            'tier_label' => $tier->label(),
            'thresholds' => ['medium' => $medium, 'high' => $high, 'ontime' => $onTimeThreshold],
            'within_ontime_threshold' => $delayHours <= $onTimeThreshold,
            'reason' => $this->reason($shipment, $delayHours, $tier, $medium, $high),
        ];
    }

    public function tierFor(float $delayHours): DelayTier
    {
        if ($delayHours <= 0) {
            return DelayTier::ON_TIME;
        }

        if ($delayHours <= (float) config('cargotrace.delay.medium_hours')) {
            return DelayTier::LOW;
        }

        if ($delayHours <= (float) config('cargotrace.delay.high_hours')) {
            return DelayTier::MEDIUM;
        }

        return DelayTier::HIGH;
    }

    private function reason(Shipment $shipment, float $delayHours, DelayTier $tier, float $medium, float $high): string
    {
        if ($shipment->actual_arrival !== null) {
            return $delayHours > 0
                ? sprintf('Delivered %.1f h after the expected arrival.', $delayHours)
                : sprintf('Delivered %.1f h ahead of the expected arrival.', abs($delayHours));
        }

        if ($delayHours > 0) {
            $window = match ($tier) {
                DelayTier::LOW => sprintf('0–%s h window', $this->formatHours($medium)),
                DelayTier::MEDIUM => sprintf('%s–%s h window', $this->formatHours($medium), $this->formatHours($high)),
                DelayTier::HIGH => sprintf('more than %s h', $this->formatHours($high)),
                default => 'unknown window',
            };

            return sprintf('Estimated arrival is %.1f h late (%s).', $delayHours, $window);
        }

        return 'Estimated arrival is within the expected arrival window.';
    }

    private function unknown(?Carbon $expected, ?Carbon $reference): array
    {
        return [
            'expected_arrival' => $expected,
            'eta' => $reference,
            'has_eta' => false,
            'delayed' => false,
            'delay_hours' => null,
            'tier' => DelayTier::UNKNOWN,
            'tier_label' => DelayTier::UNKNOWN->label(),
            'thresholds' => [
                'medium' => (float) config('cargotrace.delay.medium_hours'),
                'high' => (float) config('cargotrace.delay.high_hours'),
                'ontime' => (float) config('cargotrace.delay.ontime_threshold_hours'),
            ],
            'within_ontime_threshold' => false,
            'reason' => 'No estimated arrival has been recorded yet.',
        ];
    }

    private function formatHours(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.');
    }
}
