<?php
return [
    'enabled'=>(bool)env('VERIF_STAFF_SYNC_ENABLED',false),
    'url'=>(string)env('VERIF_API_URL',''),
    'token'=>(string)env('VERIF_API_TOKEN',''),
];
