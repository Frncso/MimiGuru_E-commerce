<?php
/**
 * Server-side validation. HTML5 checks in the form are a convenience; this is the real check.
 *
 *   $errors = validate($_POST, [
 *       'username' => 'required|min:3|max:30|username',
 *       'email'    => 'required|email|max:120',
 *       'price'    => 'required|money',
 *   ]);
 *   if ($errors) { render('...', ['errors' => $errors, 'old' => $_POST]); return; }
 *
 * Returns ['field' => 'First error message', ...]; empty array means valid.
 */
function validate(array $data, array $rules, array $labels = []): array
{
    $errors = [];
    foreach ($rules as $field => $ruleString) {
        $raw = $data[$field] ?? '';
        $value = is_string($raw) ? trim($raw) : $raw;
        $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        $rulesList = explode('|', $ruleString);
        $isEmpty = $value === '' || $value === null || $value === [];

        foreach ($rulesList as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            if ($isEmpty && $name !== 'required') {
                continue; // optional and empty: skip other checks
            }
            $error = match ($name) {
                'required' => $isEmpty ? "{$label} is required." : null,
                'min'      => mb_strlen((string) $value) < (int) $arg ? "{$label} must be at least {$arg} characters." : null,
                'max'      => mb_strlen((string) $value) > (int) $arg ? "{$label} must be at most {$arg} characters." : null,
                'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "Enter a valid email address.",
                'username' => preg_match('/^[A-Za-z0-9_]+$/', (string) $value) ? null : "{$label} can only use letters, numbers and underscores.",
                'ph_mobile'=> preg_match('/^09\d{9}$/', (string) $value) ? null : "Enter an 11-digit mobile number starting with 09.",
                'int'      => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "{$label} must be a whole number.",
                'min_value'=> (float) $value < (float) $arg ? "{$label} must be at least {$arg}." : null,
                'max_value'=> (float) $value > (float) $arg ? "{$label} must be at most {$arg}." : null,
                'money'    => preg_match('/^\d{1,8}(\.\d{1,2})?$/', (string) $value) ? null : "{$label} must be an amount like 250 or 250.50.",
                'in'       => in_array((string) $value, explode(',', (string) $arg), true) ? null : "Choose a valid {$label}.",
                'same'     => $value === trim((string) ($data[$arg] ?? '')) ? null : "{$label} does not match.",
                default    => throw new InvalidArgumentException("Unknown validation rule: {$name}"),
            };
            if ($error !== null) {
                $errors[$field] = $error;
                break;
            }
        }
    }
    return $errors;
}

/** Print a field's error under an input:  <?= field_error($errors, 'email') ?> */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error">' . e($errors[$field]) . '</p>' : '';
}
