<?php
return [
    'finance_pilot'=>env('FINANCE_PILOT_ENABLED',false),
    'admin_academic_writes'=>env('ADMIN_ACADEMIC_WRITES_ENABLED',false),
    'admin_exports'=>env('ADMIN_EXPORTS_ENABLED',false),
    'admin_staff_writes'=>env('ADMIN_STAFF_WRITES_ENABLED',false),
    'storage_root'=>env('PORTAL_STORAGE_ROOT',dirname(base_path()).'/storage'),
    'legacy_assets_root'=>env('PORTAL_LEGACY_ASSETS_ROOT',dirname(base_path()).'/assets'),
];
