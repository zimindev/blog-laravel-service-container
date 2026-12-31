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
