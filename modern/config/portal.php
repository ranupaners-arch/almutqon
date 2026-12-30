<?php
return [
    'finance_pilot'=>env('FINANCE_PILOT_ENABLED',false),
    'storage_root'=>env('PORTAL_STORAGE_ROOT',dirname(base_path()).'/storage'),
    'legacy_assets_root'=>env('PORTAL_LEGACY_ASSETS_ROOT',dirname(base_path()).'/assets'),
];
