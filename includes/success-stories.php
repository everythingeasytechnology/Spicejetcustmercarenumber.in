<?php

const SUCCESS_STORY_CATEGORIES = [
    'ground' => 'Ground Staff',
    'cabin' => 'Cabin Crew',
    'ops' => 'Airport Ops',
];

function getSuccessStories(mysqli $conn): array
{
    $result = $conn->query('SELECT id, reference_code, candidate_name, category, job_role, location, training_date,
        appointment_status, is_verified, quote, notice_url FROM success_stories ORDER BY id DESC');

    if ($result === false) {
        throw new mysqli_sql_exception('Unable to read success stories.', $conn->errno);
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}
