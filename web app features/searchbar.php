<?php

// Search options shown in the mentor browsing search form.
const SEARCH_FIELDS_BROWSING_SYSTEM = [
    'all' => 'Search by everything',
    'name' => 'Search by name',
    'career' => ' Search by current career',
    'email' => 'Search by email',
];

// Map a selected search field to the matching database column.
function findSearchParameter(string $field): ?string
{
    return match ($field) {
        'name' => "CONCAT_WS(' ', first_name, last_name)",
        'career' => 'current_career',
        'email' => 'email',
        default => null,
    };
}

// Find mentors matching the search text and selected field.
function findMentorsForBrowsing(mysqli $db, string $searchQuery, string $field = 'all'): array
{
    $sql = 'SELECT mentor_id AS id, first_name, last_name, current_career, picture_path
            FROM mentorstb';

    if ($searchQuery !== '') {
        $term = '%' . $searchQuery . '%';
        $column = findSearchParameter($field);

        if ($column !== null) {
            $sql .= " WHERE {$column} LIKE ?";
        } else {
            $sql .= " WHERE CONCAT_WS(' ', first_name, last_name) LIKE ?
                      OR current_career LIKE ? OR email LIKE ?";
        }
    }
    $sql .= ' ORDER BY first_name, last_name';

    $query = $db->prepare($sql);
    if ($searchQuery !== '') {
        $column = findSearchParameter($field);
        if ($column !== null) {
            $query->bind_param('s', $term);
        } else {
            $query->bind_param('sss', $term, $term, $term);
        }
    }
    $query->execute();
    $result = $query->get_result();
    $mentors = $result->fetch_all(MYSQLI_ASSOC);

    $result->free();
    $query->close();

    return $mentors;
}

// Render the mentor browsing search form.
function SearchbarMentorBrowsing(string $searchQuery, string $field = 'all'): void
{
    ?>
    <form class="searchbar" method="get" action="browsing-system.php">
        <select class="search-field" name="field" aria-label="Search by">
            <?php foreach (SEARCH_FIELDS_BROWSING_SYSTEM as $value => $label): ?>
                <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $value === $field ? 'selected' : '' ?>>
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input
            class="search"
            id="mentor-search"
            name="search"
            type="search"
            aria-label="Search term"
            placeholder="Search mentors..."
            value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
        >
        <button class="search button" type="submit">Search</button>
        <?php if ($searchQuery !== ''): ?>
            <a href="browsing-system.php">Clear</a>
        <?php endif; ?>
    </form>
    <?php
}
