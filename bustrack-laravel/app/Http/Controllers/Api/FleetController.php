<?php

namespace App\Http\Controllers\Api;

use App\Support\Fleet;
use Illuminate\Http\Request;

class FleetController
{
    public function index(Request $request, string $resource)
    {
        $table = Fleet::TABLES[$resource] ?? abort(404);
        $data = $request->validate(['q' => 'nullable|string|max:100', 'per_page' => 'nullable|integer|min:1|max:50']);
        $column = $resource === 'schedules' ? 'label' : 'name';

        return $request->user()->tenant()->table($table)
            ->when($data['q'] ?? null, fn ($query, $term) => $query->where($column, 'like', '%'.$term.'%'))
            ->orderByDesc('id')->paginate($data['per_page'] ?? 10)->withQueryString()
            ->through($this->serialize(...));
    }

    public function show(Request $request, string $resource, int $id)
    {
        $table = Fleet::TABLES[$resource] ?? abort(404);
        $record = $request->user()->tenant()->table($table)->find($id) ?? abort(404);

        return ['data' => $this->serialize($record)];
    }

    public function store(Request $request, Fleet $fleet, string $resource)
    {
        $record = $fleet->save($request->user()->tenant(), $resource, $request);

        return response()->json(['data' => $this->serialize($record)], 201)
            ->header('Location', route('api.fleet.show', ['resource' => $resource, 'id' => $record->id]));
    }

    public function update(Request $request, Fleet $fleet, string $resource, int $id)
    {
        $record = $fleet->save($request->user()->tenant(), $resource, $request, $id);

        return ['data' => $this->serialize($record)];
    }

    public function destroy(Request $request, Fleet $fleet, string $resource, int $id)
    {
        $fleet->delete($request->user()->tenant(), $resource, $id);

        return response()->noContent();
    }

    private function serialize(object $record): object
    {
        if (isset($record->stops)) {
            $record->stops = json_decode($record->stops, true, 512, JSON_THROW_ON_ERROR);
        }

        return $record;
    }
}
