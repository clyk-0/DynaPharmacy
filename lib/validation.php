<?php
function validate_required(array $data, array $fields): array
{
    $errors = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
            $errors[$field] = 'Required.';
        }
    }
    return $errors;
}

function validate_int(string $value, string $field, array &$errors): void
{
    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
        $errors[$field] = 'Must be an integer.';
    }
}

function validate_date(string $value, string $field, array &$errors): void
{
    $dt = date_create($value);
    if (!$dt) {
        $errors[$field] = 'Invalid date.';
    }
}

function validate_positive(string $value, string $field, array &$errors): void
{
    $num = filter_var($value, FILTER_VALIDATE_INT);
    if ($num === false || $num < 0) {
        $errors[$field] = 'Must be zero or positive.';
    }
}
