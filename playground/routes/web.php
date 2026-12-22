<?php

use App\Support\PlaygroundSpec;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

// The only page of this app: the Table Builder's live preview, embedded by the docs.
Route::get('/embed', function (Request $request) {
    $theme = $request->query('theme') === 'dark' ? 'dark' : 'light';

    try {
        $spec = PlaygroundSpec::decode($request->query('spec'));
    } catch (ValidationException $e) {
        return response()->view('embed-error', ['errors' => $e->errors(), 'theme' => $theme], 422);
    }

    return view('embed', ['spec' => $spec, 'theme' => $theme, 'docsOrigins' => config('playground.docs_origins')]);
})->middleware('throttle:60,1');
