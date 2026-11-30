<?php
// Cache only within this PHP request; edits in phpMyAdmin appear on the next request.
function settingRecord($key) {
    if (!array_key_exists($key,$GLOBALS['SETTING_RECORDS'] ?? [])) {
        $GLOBALS['SETTING_RECORDS'][$key] = query('SELECT NoiDung FROM caidatgiaodien WHERE MaCaiDat=?',[$key])->fetchColumn();
    }
    return $GLOBALS['SETTING_RECORDS'][$key];
}
function forgetSettingRecord($key) { unset($GLOBALS['SETTING_RECORDS'][$key]); }
