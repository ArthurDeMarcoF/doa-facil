<?php

return [
    'proxies' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('APP_TRUSTED_PROXIES', ''))),
        fn (string $address): bool => filter_var($address, FILTER_VALIDATE_IP) !== false,
    )),
];
