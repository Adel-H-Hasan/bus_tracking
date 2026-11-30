<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('university.{id}.buses', fn (User $user, int $id) => $user->university_id === $id && $user->canTrack());
Broadcast::channel('university.{id}.admin', fn (User $user, int $id) => $user->enabled && $user->university_id === $id && $user->role === 'admin');
Broadcast::channel('driver.{id}', fn (User $user, int $id) => $user->enabled && $user->id === $id && $user->role === 'driver' && $user->tenant()->operational());
