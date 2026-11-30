<?php

namespace App\Support;

class CampusOverview
{
    public function build(Tenant $tenant, int $days): array
    {
        $start = today()->subDays($days - 1);
        $activity = $tenant->table('trips')->where('demo', false)->whereBetween('ended_at', [$start, now()])
            ->selectRaw('DATE(ended_at) AS day, COUNT(*) AS trips, SUM(riders) AS boardings')
            ->groupByRaw('DATE(ended_at)')->get()->keyBy('day');

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $counts = $activity->get($day->toDateString());
            $series[] = [
                'date' => $day,
                'trips' => (int) ($counts->trips ?? 0),
                'boardings' => (int) ($counts->boardings ?? 0),
            ];
        }

        $fleet = $tenant->table('buses', 'b')->leftJoin('trips as tr', function ($join) {
            $join->on('tr.active_bus_id', '=', 'b.id')->on('tr.university_id', '=', 'b.university_id');
        })->selectRaw('COUNT(*) AS buses, COUNT(tr.id) AS live,
            SUM(CASE WHEN tr.riders >= b.capacity THEN 1 ELSE 0 END) AS full,
            SUM(CASE WHEN tr.id IS NOT NULL THEN b.capacity ELSE 0 END) AS seats,
            SUM(CASE WHEN tr.id IS NOT NULL THEN tr.riders ELSE 0 END) AS riders')->first();

        $seats = (int) $fleet->seats;
        $riders = (int) $fleet->riders;
        $full = (int) $fleet->full;
        $feedback = $tenant->table('feedback')->whereBetween('created_at', [$start, now()])
            ->selectRaw('COUNT(*) AS total, COUNT(reviewed_at) AS reviewed')->first();
        $activeStudents = $tenant->validPasses()->join('users as students', 'students.id', '=', 'p.student_id')
            ->where('students.enabled', true)->where('students.university_id', $tenant->id)
            ->where('students.role', 'student')->distinct()->count('p.student_id');
        $enabledStudents = $tenant->table('users')->where('role', 'student')->where('enabled', true)->count();

        return [
            'days' => $days, 'series' => $series, 'seats' => $seats, 'riders' => $riders,
            'occupancy' => $seats > 0 ? min(100, (int) round(100 * $riders / $seats)) : null,
            'fleet' => [
                ['label' => 'Live with seats', 'value' => max(0, $fleet->live - $full), 'tone' => 'green'],
                ['label' => 'Full', 'value' => $full, 'tone' => 'orange'],
                ['label' => 'Offline', 'value' => $fleet->buses - $fleet->live, 'tone' => 'neutral'],
            ],
            'passes' => [
                ['label' => 'Active pass', 'value' => $activeStudents, 'tone' => 'blue'],
                ['label' => 'No active pass', 'value' => max(0, $enabledStudents - $activeStudents), 'tone' => 'neutral'],
            ],
            'feedback' => [
                ['label' => 'Reviewed', 'value' => (int) $feedback->reviewed, 'tone' => 'green'],
                ['label' => 'Unread', 'value' => $feedback->total - $feedback->reviewed, 'tone' => 'orange'],
            ],
        ];
    }
}
