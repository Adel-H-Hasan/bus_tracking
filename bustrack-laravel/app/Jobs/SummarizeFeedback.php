<?php

namespace App\Jobs;

use App\Events\RefreshDashboard;
use App\Support\FeedbackAi;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SummarizeFeedback implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = [30, 120];

    public $timeout = 105;

    public $uniqueFor = 1800;

    public function __construct(public int $universityId, public string $period, public bool $manual = false) {}

    public function uniqueId(): string
    {
        return $this->universityId.':'.$this->period;
    }

    public function handle(FeedbackAi $ai): void
    {
        $t = new Tenant($this->universityId);
        $existing = $t->table('summaries')->where('period', $this->period)->first();
        $query = $t->table('feedback', 'f')->leftJoin('buses as b', 'b.id', '=', 'f.bus_id')
            ->whereDate('f.created_at', $this->period);
        if ($existing && (! $this->manual || ! (clone $query)->where('f.created_at', '>', $existing->updated_at)->exists())) {
            return;
        }
        $comments = (clone $query)->latest('f.id')->limit(40)->get(['f.body', 'f.category', 'f.urgency', 'b.name as bus']);
        if ($comments->isEmpty() || ! ($month = $ai->reserve($t))) {
            return;
        }
        $counts = (clone $query)->groupBy('f.category')->selectRaw('f.category, count(*) as total')->get();
        $top = (clone $query)->whereNotNull('f.bus_id')->groupBy('f.bus_id', 'b.name')
            ->selectRaw('b.name as bus, count(*) as total')->orderByDesc('total')->first();
        [$result, $tokens] = $ai->generate(
            'Summarize the major themes and urgent issues from the supplied campus feedback. Write separate concise Arabic and English summaries. Where useful, use the supplied counts and most mentioned bus.',
            ['category_counts' => $counts->map(fn ($row) => (array) $row)->all(), 'most_mentioned_bus' => $top ? (array) $top : null, 'comments' => $comments->map(fn ($row) => (array) $row)->all()],
            ['ar' => ['type' => 'string'], 'en' => ['type' => 'string']]
        );
        $ai->usage($t, $month, $tokens);
        if (empty($result['ar']) || empty($result['en']) || ! is_string($result['ar']) || ! is_string($result['en'])) {
            throw new \UnexpectedValueException('The feedback model returned an invalid summary.');
        }
        DB::table('summaries')->upsert([[
            'university_id' => $t->id, 'period' => $this->period, 'sample_size' => $comments->count(),
            'body' => json_encode($result, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]], ['university_id', 'period'], ['sample_size', 'body', 'updated_at']);
        RefreshDashboard::send("university.{$t->id}.admin", 'summary');
    }
}
