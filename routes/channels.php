<?php

use App\Models\Portfolio;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('portfolio-{id}-{type}', function ($user, $id, $type) {
    $portfolio = Portfolio::find($id);

    return $portfolio && (int) $user->id === (int) $portfolio->user_id;
});

Broadcast::channel('portfolio-{id}', function ($user, $id) {
    $portfolio = Portfolio::find($id);

    return $portfolio && (int) $user->id === (int) $portfolio->user_id;
});
