# Laravel Service Container, Providers and Facades 🧰

![Laravel Service Container, Providers and Facades](cover.png)

> How Laravel creates objects by itself, what bind and singleton do, what a service provider is for and how facades work inside.

📖 Read on the blog: [blog.zimin.dev/laravel-service-container-providers-facades](https://blog.zimin.dev/laravel-service-container-providers-facades/)

▶️ Live demo: [zimindev.github.io/blog-laravel-service-container](https://zimindev.github.io/blog-laravel-service-container/)

Hi, friends! You write `public function store(Mailer $mailer)`, and Laravel somehow brings you a mailer. Behind this magic there is a box with recipes: the service container. Let's open it.

```php
<?php
use Illuminate\Support\Facades\Facade;

interface Payment { public function pay(int $sum): string; }

class CardPayment implements Payment
{
    public function pay(int $sum): string { return "💳 Paid $sum by card"; }
}

class Checkout
{
    public function __construct(private Payment $payment) {}
    public function finish(int $sum): string { return $this->payment->pay($sum); }
}

app()->bind(Payment::class, CardPayment::class);

// nobody writes new CardPayment: the container did it
echo app(Checkout::class)->finish(240), "\n";

class Pay extends Facade
{
    protected static function getFacadeAccessor(): string { return Payment::class; }
}
echo Pay::pay(95), "\n";

app()->bind('dice', fn () => random_int(1, 1_000_000));
app()->singleton('id', fn () => random_int(1, 1_000_000));
echo 'bind:      ', app('dice') === app('dice') ? 'the same' : 'new every time', "\n";
echo 'singleton: ', app('id') === app('id') ? 'the same' : 'new every time', "\n";
```

## The road of a request

```text
public/index.php
  → the application is created (bootstrap/app.php)
  → service providers: register(), then boot()
  → middleware
  → the router finds a route
  → the controller, its dependencies come from the container
  → the response goes back through the middleware
```

## When you do not need to write anything

If a class asks only for other ordinary classes, the container will manage by itself:

```php
final class ReportController
{
    public function __construct(private ReportBuilder $builder) {}

    public function show(Request $request, PdfExporter $pdf): Response
    {
        return $pdf->download($this->builder->build($request->user()));
    }
}
```

## When a recipe is needed

- The class asks for an **interface**: which implementation to take?
- The constructor needs a string or a number, for example an API key.
- The object is expensive, and one is enough for the whole request.

`app/Providers/AppServiceProvider.php`:

```php
<?php

namespace App\Providers;

use App\Services\CardPayment;
use App\Services\Payment;
use App\Services\WeatherClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Payment::class, CardPayment::class);

        $this->app->singleton(WeatherClient::class, fn () => new WeatherClient(
            key: config('services.weather.key'),
        ));
    }

    public function boot(): void
    {
        // everything is registered already, you can use other services
    }
}
```

`register` only puts recipes into the box. Everything else goes to `boot`: when `register` runs, other providers may not be ready yet.

## bind, singleton, scoped

- `bind`: a new object every time.
- `singleton`: one for the whole life of the application.
- `scoped`: one for a request or a queue job. It is safer than `singleton` in Octane and in queues, where the application lives for a long time.

## What a facade is

`Cache::get('key')` looks like a static call but it is not. A facade takes an object from the container and calls its method:

```php
Cache::get('key');
app('cache')->get('key'); // the same
cache('key');             // a helper, again the same
```

## Facade or constructor

A facade is short and convenient in controllers and routes. In your own services it is better to ask through the constructor: the first line shows what the class depends on.

## Why it is worth it

In a test you replace one recipe, and the whole site uses a fake payment:

```php
$this->app->bind(Payment::class, FakePayment::class);
```

Read more: [the service container in the Laravel documentation](https://laravel.com/docs/13.x/container).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real Laravel application in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-laravel-playground](https://github.com/zimindev/blog-laravel-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-the-road-of-a-request.txt](examples/02-the-road-of-a-request.txt)
- [03-when-you-do-not-need-to-write-anything.php](examples/03-when-you-do-not-need-to-write-anything.php)
- [04-when-a-recipe-is-needed.php](examples/04-when-a-recipe-is-needed.php)
- [05-what-a-facade-is.php](examples/05-what-a-facade-is.php)
- [06-why-it-is-worth-it.php](examples/06-why-it-is-worth-it.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
