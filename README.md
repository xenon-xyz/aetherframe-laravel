<p>
  <a href="https://aetherframe.io">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://docs.aetherframe.io/brand/lockup-dark.svg" />
      <img src="https://docs.aetherframe.io/brand/lockup-light.svg" alt="aetherframe" width="194" height="36" />
    </picture>
  </a>
</p>

# aetherframe/laravel

`aetherframe/laravel` connects [`aetherframe/php`](https://docs.aetherframe.io/sdks/php/) to laravel. it binds a configured `Aetherframe\Sdk\Client` that sends through laravel's http client, publishes its configuration, and renders stored permalinks with the `<x-aetherframe::embed>` blade component.

## requirements

- laravel 12 on php 8.2 or later, or laravel 13 on php 8.3 or later.
- a `live` api key from the aetherframe dashboard, on a plan that includes `apiAccess`, on the server that creates embeds. a server that only renders stored permalinks needs no key.

## install the package

composer installs the package from packagist, with the php client it builds on:

```sh
composer require aetherframe/laravel
```

package discovery registers `Aetherframe\Laravel\AetherframeServiceProvider`.

## configure the key pair

add the key pair to the server's environment:

```dotenv
AETHERFRAME_PUBLIC_KEY=<64 lowercase hex characters>
AETHERFRAME_SECRET_KEY=afsk_<64 lowercase hex characters>
```

the package reads them through `config('aetherframe.public_key')` and `config('aetherframe.secret_key')`. run `php artisan config:cache` again after changing them if your deployment caches configuration. to edit the configuration file itself, publish it:

```sh
php artisan vendor:publish --tag=aetherframe-config
```

## create an embed

inject `Aetherframe\Sdk\Client` into the action that saves the embed, after authorizing the edit and validating the url:

```php
<?php

namespace App\Http\Controllers;

use Aetherframe\Sdk\Client;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ArticleEmbedController
{
    public function store(Request $request, Article $article, Client $aetherframe): RedirectResponse
    {
        Gate::authorize('update', $article);
        $validated = $request->validate(['url' => ['required', 'url:http,https', 'max:2048']]);

        $frame = $aetherframe->createEmbed($validated['url'], theme: 'light');
        $article->update(['embed_permalink' => $frame->src]);

        return back();
    }
}
```

`createEmbed()` creates the embed of the url, or returns the one the account already owns without spending another creation from the plan. the container resolves the client when it is first injected, so a missing key fails there with a message that names the configuration key. the http client sends the request with a 3-second connect timeout and a 30-second total timeout, and without following redirects.

## render the permalink in blade

load the browser sdk once in your layout:

```html
<script src="https://js.aetherframe.io/v1/sdk.js" crossorigin="anonymous" defer></script>
```

then render each stored permalink:

```blade
<x-aetherframe::embed :src="$article->embed_permalink" title="article video" />
```

| attribute | default | effect |
|---|---|---|
| `src` | required | the stored permalink. the component throws `InvalidArgumentException` for any value outside the permalink format, so a url on another origin cannot reach the page. |
| `title` | `aetherframe embed` | the iframe's accessible name. blade escapes it. |
| `lazy` | `true` | `:lazy="false"` loads the frame as soon as the sdk finds it. |
| `manual` | `false` | `:manual="true"` adds `data-aef="manual"`, so the sdk leaves the frame for your own `mount()` call. |
| `class`, `id` | none | passed to the iframe. the component drops every other attribute, so `src`, `srcdoc` and `referrerpolicy` stay under the sdk's control. |

pass booleans with a leading colon: `lazy="false"` is the string `"false"`, which blade treats as true. the component renders `iframe[data-aef-src]`, which the sdk mounts on the first render and after partial navigation.

## handle failures

| exception | when |
|---|---|
| `InvalidArgumentException` | a key, url or theme breaks the request contract, or a configuration key is missing. no request is sent. |
| `Aetherframe\Sdk\ApiException` | the api refused the request. read `status`, `reason` (the api's `code`), `retryAfterSeconds` and `details`. |
| `Illuminate\Http\Client\ConnectionException` | laravel's http client could not connect or timed out. |
| `UnexpectedValueException` | a success response broke the response contract. |
| `RuntimeException` | the response body could not be read to its end. |

calling `createEmbed()` again after a timeout or a `503` is safe, because each call signs a new token and an embed the account already owns is returned without spending another creation. the [php client's reference](https://docs.aetherframe.io/sdks/php/) describes each exception's fields.

## test code that creates embeds

`Http::fake()` intercepts the client's requests, so a feature test runs without network access. the keys only need the expected format:

```php
use Aetherframe\Sdk\Client;
use Illuminate\Support\Facades\Http;

config([
    'aetherframe.public_key' => str_repeat('1', 64),
    'aetherframe.secret_key' => 'afsk_' . str_repeat('2', 64),
]);

Http::fake([
    Client::ENDPOINT => Http::response([
        'provider' => ['name' => 'YouTube', 'url' => 'https://www.youtube.com'],
        'width' => 640,
        'height' => 360,
        'embedType' => 'video',
        'aetherframeUrl' => 'https://aef.to/Ab3xY9?w=640&h=360&t=light',
        'aetherframeHtml' => '',
    ]),
]);
```

## troubleshooting

- **`Configuration value for key [aetherframe.public_key] must be a string`.** the environment variable is unset, or the cached configuration predates it.
- **every request answers `401`.** check that both keys belong to the same active `live` api key and that the server clock is synchronized: the api refuses a token issued more than 60 seconds ahead of its own clock.
- **`ConnectionException` after 30 seconds.** creation waits on the provider, which can answer slowly. retry the call: if the first request created the embed, the retry returns it.
- **the frame stays empty.** the page lacks the browser sdk script, or the frame uses `:manual="true"` and nothing calls `mount()`.

## license

MIT. see [LICENSE](LICENSE).
