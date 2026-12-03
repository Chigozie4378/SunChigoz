<?php

$storefront = env('STOREFRONT_URL', 'https://sunchigoz.test:8443');
$inventory = env('INVENTORY_URL', 'https://inv.sunchigoz.test:8443');
if ($storefront !== 'https://sunchigoz.test:8443' || $inventory !== 'https://inv.sunchigoz.test:8443'
    || env('APP_URL', $storefront) !== $storefront) {
    throw new RuntimeException('Invalid local SunChigoz host configuration.');
}

return [
    'storefront_url' => $storefront,
    'inventory_url' => $inventory,
    'storefront_host' => 'sunchigoz.test',
    'inventory_host' => 'inv.sunchigoz.test',
];
