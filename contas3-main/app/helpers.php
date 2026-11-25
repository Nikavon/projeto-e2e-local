<?php

declare(strict_types=1);

function money(float $amount): string
{
    return number_format($amount, 2, ',', '.');
}

function random_sha256(): string
{
    return hash('sha256', uniqid());
}

function short_sha256(): string
{
    return substr(random_sha256(), 0, 7);
}
