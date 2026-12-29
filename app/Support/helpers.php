<?php

use App\Services\SettingsService;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('show_prices')) {
    function show_prices(): bool
    {
        return app(SettingsService::class)->bool('show_prices');
    }
}

if (! function_exists('inr')) {
    /** Format an amount in Indian Rupees with Indian digit grouping (1,23,456.00). */
    function inr(mixed $amount, bool $symbol = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $amount = round((float) $amount, 2);
        $negative = $amount < 0;
        [$int, $dec] = explode('.', number_format(abs($amount), 2, '.', ''));
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '') {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }

        return ($negative ? '-' : '').($symbol ? 'Rs. ' : '').$int.'.'.$dec;
    }
}

if (! function_exists('financial_year')) {
    /** Financial year label for a date, e.g. 2026-27 for any date from 1 Apr 2026 to 31 Mar 2027. */
    function financial_year(?Carbon $date = null): string
    {
        $date ??= now();
        $startMonth = (int) setting('financial_year_start_month', 4);
        $startYear = $date->month >= $startMonth ? $date->year : $date->year - 1;

        return $startYear.'-'.substr((string) ($startYear + 1), -2);
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date($date, string $format = 'd M Y'): string
    {
        return $date ? Carbon::parse($date)->timezone(config('app.timezone'))->format($format) : '—';
    }
}

if (! function_exists('fmt_datetime')) {
    function fmt_datetime($date): string
    {
        return fmt_date($date, 'd M Y, h:i A');
    }
}
