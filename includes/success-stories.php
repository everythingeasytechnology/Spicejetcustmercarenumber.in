<?php

const SUCCESS_STORY_CATEGORIES = [
    'ground' => 'Ground Staff',
    'cabin' => 'Cabin Crew',
    'ops' => 'Airport Ops',
];
const SUCCESS_STORY_PHOTO_MAX_BYTES = 2 * 1024 * 1024;
const SUCCESS_STORY_PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function getSuccessStories(mysqli $conn): array
{
    $columns = 'story.id, story.reference_code, story.candidate_name, story.category, story.job_role, story.location,
        story.training_date, story.appointment_status, story.is_verified, story.quote, story.notice_url';
    try {
        $result = $conn->query("SELECT $columns, photo.story_id IS NOT NULL AS has_photo
            FROM success_stories AS story LEFT JOIN success_story_photos AS photo ON photo.story_id = story.id
            ORDER BY story.id DESC");
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1146) {
            throw $error;
        }
        $result = $conn->query("SELECT $columns, 0 AS has_photo FROM success_stories AS story ORDER BY story.id DESC");
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}
