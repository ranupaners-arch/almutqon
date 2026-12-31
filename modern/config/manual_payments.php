<?php
return [
 'enabled'=>(bool)env('MANUAL_PAYMENT_INSTRUCTIONS_ENABLED',false),
 'bank_channels'=>[
  'BSI'=>['label'=>'BSI','name'=>(string)env('MANUAL_BANK_BSI_NAME',''),'number'=>(string)env('MANUAL_BANK_BSI_NUMBER','')],
  'BRI'=>['label'=>'BRI','name'=>(string)env('MANUAL_BANK_BRI_NAME',''),'number'=>(string)env('MANUAL_BANK_BRI_NUMBER','')],
  'KROM'=>['label'=>'KROM','name'=>(string)env('MANUAL_BANK_KROM_NAME',''),'number'=>(string)env('MANUAL_BANK_KROM_NUMBER','')],
  'SEABANK'=>['label'=>'SeaBank','name'=>(string)env('MANUAL_BANK_SEABANK_NAME',''),'number'=>(string)env('MANUAL_BANK_SEABANK_NUMBER','')],
 ],
 'ewallet_channels'=>[
  'ShopeePay'=>['label'=>'ShopeePay','name'=>(string)env('MANUAL_WALLET_SHOPEEPAY_NAME',''),'number'=>(string)env('MANUAL_WALLET_SHOPEEPAY_NUMBER','')],
  'DANA'=>['label'=>'DANA','name'=>(string)env('MANUAL_WALLET_DANA_NAME',''),'number'=>(string)env('MANUAL_WALLET_DANA_NUMBER','')],
  'GoPay'=>['label'=>'GoPay','name'=>(string)env('MANUAL_WALLET_GOPAY_NAME',''),'number'=>(string)env('MANUAL_WALLET_GOPAY_NUMBER','')],
 ],
 'qris_image'=>(string)env('MANUAL_QRIS_IMAGE',''),
];
