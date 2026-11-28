<?php

declare(strict_types=1);

namespace App\Console;

interface Command
{
    public function name(): string;

    public function description(): string;

    public function handle(Input $input, Output $output): int;
}
