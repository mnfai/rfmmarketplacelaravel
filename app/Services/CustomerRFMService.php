<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\FollowUp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerRFMService
{
    public function recalculateAll(): array
    {
        $updated = 0;
        $segments = [
            'champion'    => 0,
            'loyal'       => 0,
            'at_risk'     => 0,
            'lost'        => 0,
            'new'         => 0,
            'repeat'      => 0,
            'top_spender' => 0,
        ];

        Customer::chunkById(500, function ($customers) use (&$updated, &$segments) {
            DB::transaction(function () use ($customers, &$updated, &$segments) {
                foreach ($customers as $customer) {
                    $scores  = $this->scoreCustomer($customer);
                    $segment = $this->assignSegmentForCustomer($customer, $scores['r'], $scores['f'], $scores['m']);
                    $tag     = $this->assignLifecycleTag($customer);
                    $isTop   = $this->flagTopSpender($customer);

                    $customer->update([
                        'rfm_r'          => $scores['r'],
                        'rfm_f'          => $scores['f'],
                        'rfm_m'          => $scores['m'],
                        'rfm_score'      => $scores['score'],
                        'rfm_segment'    => $segment,
                        'is_top_spender' => $isTop,
                        'tag'            => $tag,
                    ]);

                    $this->syncFollowUpSegment($customer, $segment);

                    $segments[$segment] = ($segments[$segment] ?? 0) + 1;
                    if ($isTop) {
                        $segments['top_spender']++;
                    }
                    $updated++;
                }
            });
        });

        return ['customers_updated' => $updated, 'segments' => $segments];
    }

    private function scoreCustomer(Customer $c): array
    {
        $today = today();

        // Recency score
        $daysSinceLast = $c->last_order_at
            ? $today->diffInDays($c->last_order_at)
            : 999;

        $r = match (true) {
            $daysSinceLast <= 30  => 4,
            $daysSinceLast <= 60  => 3,
            $daysSinceLast <= 90  => 2,
            default               => 1,
        };

        // Frequency score
        $f = match (true) {
            $c->total_orders >= 8 => 4,
            $c->total_orders >= 5 => 3,
            $c->total_orders >= 3 => 2,
            default               => 1,
        };

        // Monetary score
        $m = match (true) {
            $c->total_spend >= 1_500_000 => 4,
            $c->total_spend >= 750_000   => 3,
            $c->total_spend >= 300_000   => 2,
            default                       => 1,
        };

        return ['r' => $r, 'f' => $f, 'm' => $m, 'score' => "{$r}{$f}{$m}"];
    }

    public function assignSegmentForCustomer(Customer $c, int $r, int $f, int $m): string
    {
        if ($r >= 3 && $f >= 3 && $m >= 3) {
            return 'champion';
        }
        if ($f >= 3 && $m >= 2) {
            return 'loyal';
        }

        if ($c->last_order_at) {
            $days = today()->diffInDays($c->last_order_at);
            if ($days > 180) {
                return 'lost';
            }
            if ($days > 90) {
                return 'at_risk';
            }
        }

        if ($c->total_orders == 1) {
            return 'new';
        }

        return 'repeat';
    }

    private function assignLifecycleTag(Customer $c): string
    {
        if ($c->total_orders >= 5 || $c->total_spend >= 500_000) {
            return 'vip';
        }

        if ($c->last_order_at && today()->diffInDays($c->last_order_at) > 180) {
            return 'lost';
        }

        if ($c->last_order_at && today()->diffInDays($c->last_order_at) > 90) {
            return 'at_risk';
        }

        if ($c->total_orders >= 2) {
            return 'repeat';
        }

        return 'new';
    }

    private function flagTopSpender(Customer $c): bool
    {
        return $c->total_spend >= 1_500_000;
    }

    private function syncFollowUpSegment(Customer $customer, string $segment): void
    {
        $mappedSegments = ['champion', 'loyal', 'at_risk', 'lost'];
        $followUpSegment = in_array($segment, $mappedSegments) ? $segment : null;

        if ($customer->followUp) {
            if ($customer->followUp->segment !== $followUpSegment) {
                $customer->followUp->update([
                    'segment'         => $followUpSegment,
                    'last_segment_at' => today(),
                ]);
            }
        }
    }
}
