<?php

/*
 * The voices of the server, see docs/fase-3-proef-stem.md. Two models make
 * eight voices, by speaking higher or lower and slower or faster. Characters
 * without a chosen voice get them in this order, so neighbours differ most.
 * Their names are in the ui.json of each language.
 */
return [
    // Without an address the browser does all the speaking.
    'url' => env('TTS_ENABLED', true) ? env('TTS_URL') : null,

    // The models speak these. A script in another language is for the browser.
    'languages' => ['nl'],

    'characters' => [
        'man' => ['model' => 'pim', 'pitch' => 1.0, 'length' => 1.0],
        'woman' => ['model' => 'nathalie', 'pitch' => 1.0, 'length' => 1.0],
        'man_low' => ['model' => 'pim', 'pitch' => 0.89, 'length' => 1.0],
        'woman_high' => ['model' => 'nathalie', 'pitch' => 1.12, 'length' => 1.0],
        'man_high' => ['model' => 'pim', 'pitch' => 1.12, 'length' => 1.0],
        'woman_low' => ['model' => 'nathalie', 'pitch' => 0.89, 'length' => 1.0],
        'man_deep' => ['model' => 'pim', 'pitch' => 0.8, 'length' => 1.08],
        'woman_bright' => ['model' => 'nathalie', 'pitch' => 1.24, 'length' => 1.0],
    ],

    // Reads the directions, and is nobody's.
    'narrator' => ['model' => 'nathalie', 'pitch' => 0.8, 'length' => 1.12],
];
