<?php
// Integer hundredths preserve DECIMAL(10,2) values without truncation.
function amountCents($amount) {
    if (!is_scalar($amount) || !preg_match('/^([0-9]{1,8})(?:\.([0-9]{1,2}))?$/D',(string)$amount,$parts)) throw new RuntimeException('Số tiền không hợp lệ.');
    return (int)$parts[1]*100+(int)str_pad($parts[2]??'',2,'0');
}
function decimalAmount($cents) {
    return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
}
