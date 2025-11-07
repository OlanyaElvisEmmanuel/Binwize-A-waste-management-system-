<?php

function fetch_scalar(mysqli $conn, string $sql, string $column, int $default = 0): int
{
    $result = $conn->query($sql);
    if (!$result) {
        return $default;
    }
    $row = $result->fetch_assoc();
    if (!$row || !isset($row[$column])) {
        return $default;
    }
    return (int)$row[$column];
}

function format_status_badge(string $status): string
{
    $map = [
        'Pending' => 'bg-warning text-dark',
        'In Progress' => 'bg-info text-white',
        'Completed' => 'bg-success',
        'Collected' => 'bg-success',
        'Reopened' => 'bg-danger',
    ];

    $class = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . ' fw-semibold px-3 py-2">' . htmlspecialchars($status) . '</span>';
}

function format_datetime(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : htmlspecialchars($value);
}


