<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class Tenant
{
    public function __construct(public int $id) {}

    public function table(string $name, ?string $alias = null): Builder
    {
        return DB::table($name, $alias)->where(($alias ?? $name).'.university_id', $this->id);
    }

    public function insert(string $table, array $values): int
    {
        return DB::table($table)->insertGetId(['university_id' => $this->id] + $values + [
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function university(): object
    {
        return DB::table('universities')->find($this->id) ?? abort(404);
    }

    public function plan(): object
    {
        return DB::table('plans')->find($this->university()->plan_id);
    }

    public function operational(): bool
    {
        return DB::table('universities')->where('id', $this->id)
            ->whereIn('status', ['trial', 'active'])->where('renews_at', '>', now())->exists();
    }

    public function lock(): void
    {
        DB::table('universities')->where('id', $this->id)->lockForUpdate()->first();
    }

    public function validPasses(?int $studentId = null): Builder
    {
        return $this->table('passes', 'p')->join('semesters as s', 's.id', '=', 'p.semester_id')
            ->where('s.university_id', $this->id)->where('p.status', 'active')
            ->whereDate('s.starts_on', '<=', today()->toDateString())
            ->whereDate('s.ends_on', '>=', today()->toDateString())
            ->when($studentId, fn (Builder $query) => $query->where('p.student_id', $studentId));
    }
}
