<?php

declare(strict_types=1);

return [
    // Confirmações e remarcações por minuto, por negócio e IP.
    'rate_limit' => (int) env('BOOKING_RATE_LIMIT', 10),
];
