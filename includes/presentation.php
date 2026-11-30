<?php
function label($value) { return appConfig('labels')[$value] ?? $value; }
function badgeClass($status) { return appConfig('badges')[$status] ?? 'info'; }
function showError($error) { if ($error !== '') echo '<div class="card" style="padding:14px 18px;border-left:3px solid var(--bad);background:var(--bad-soft);margin-bottom:20px;color:var(--bad)">' . h($error) . '</div>'; }
function field($name, $title, $value = '', $type = 'text', $required = true) {
    echo '<div class="form-group"><label>' . h($title) . '</label><input name="' . h($name) . '" type="' . h($type) . '" value="' . h($value) . '"' . ($required ? ' required' : '') . '></div>';
}
function selectField($name, $title, $options, $value = '') {
    echo '<div class="form-group"><label>' . h($title) . '</label><select name="' . h($name) . '" required><option value="">-- Chọn --</option>';
    foreach ($options as $key => $text) echo '<option value="' . h($key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . h($text) . '</option>';
    echo '</select></div>';
}
