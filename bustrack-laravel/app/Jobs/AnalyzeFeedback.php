<?php

namespace App\Jobs;

use App\Events\RefreshDashboard;
use App\Support\FeedbackAi;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class AnalyzeFeedback implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const CATEGORIES = ['delay', 'driver', 'cleanliness', 'safety', 'suggestion', 'other'];

    public $tries = 3;

    public $backoff = [30, 120];

    public $timeout = 105;

    public $uniqueFor = 1800;

    public function __construct(public int $universityId, public int $feedbackId) {}

    public function uniqueId(): string
    {
        return (string) $this->feedbackId;
    }

    public function handle(FeedbackAi $ai): void
    {
        $t = new Tenant($this->universityId);
        $item = $t->table('feedback')->find($this->feedbackId);
        if (! $item || $item->classified_at || ! ($month = $ai->reserve($t))) {
            return;
        }
        $enums = ['category' => self::CATEGORIES, 'urgency' => ['normal', 'urgent'], 'sentiment' => ['positive', 'neutral', 'negative']];
        $schema = array_map(fn ($values) => ['type' => 'string', 'enum' => $values], $enums);
        [$result, $tokens] = $ai->generate(
            'Classify the meaning of each transit complaint in Arabic (including dialects) or English. '
            .'Use delay for late arrivals, missed departures or long waits. Use driver for staff conduct, '
            .'cleanliness for dirt, safety for hazards, suggestion for proposed changes, and other only if none apply. '
            .'Use urgent for credible immediate safety risks and normal otherwise. A complaint is negative, '
            .'praise is positive, and a factual question is neutral. A late-bus complaint is delay, normal, negative.',
            ['comment' => $item->body, 'bus' => $item->bus_id], $schema
        );
        $ai->usage($t, $month, $tokens);
        foreach ($enums as $key => $values) {
            if (! in_array($result[$key] ?? null, $values, true)) {
                throw new \UnexpectedValueException('The feedback model returned an invalid classification.');
            }
        }
        $classification = array_intersect_key($result, $enums);
        if ($item->reviewed_at && $item->category) {
            unset($classification['category']);
        }
        DB::transaction(function () use ($t, $classification) {
            $query = $t->table('feedback')->where('id', $this->feedbackId);
            $latest = $query->lockForUpdate()->first();
            if ($latest?->reviewed_at && $latest->category) {
                unset($classification['category']);
            }
            $query->update($classification + ['classified_at' => now(), 'updated_at' => now(), 'model' => config('bustrack.ai_model')]);
        }, 3);
        RefreshDashboard::send("university.{$t->id}.admin", $classification['urgency'] === 'urgent' ? 'urgent' : 'classification');
    }
}
