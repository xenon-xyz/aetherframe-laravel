<?php

// The key pair of a live api key from the aetherframe dashboard. Only the server that creates
// embeds needs it: rendering a stored permalink with the blade component reads neither value.
return [
    'public_key' => env('AETHERFRAME_PUBLIC_KEY'),
    'secret_key' => env('AETHERFRAME_SECRET_KEY'),
];
