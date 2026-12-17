<?php
function findMentorsForBrowsing(mysqli $db, string $searchQuery): array  //Returns an array of mentors based on the search query. If the search query is empty, it returns all mentors.
{
    $sql = 'SELECT mentor_id AS id, first_name, last_name, current_career, picture_path
            FROM mentorstb';
    if ($searchQuery !== '') {
        $sql .= ' WHERE CONCAT_WS(\' \', first_name, last_name) LIKE ?
                  OR current_career LIKE ? OR email LIKE ?';
    }
    $sql .= ' ORDER BY first_name, last_name';

    $query = $db->prepare($sql);
    if ($searchQuery !== '') {
        $searchTerm = '%' . $searchQuery . '%';
        $query->bind_param('sss', $searchTerm, $searchTerm, $searchTerm);  // Bind the search term for name, career, and email. The 3 s's indicate that all three parameters are strings.
    }
    $query->execute();
    $result = $query->get_result();
    $mentors = $result->fetch_all(MYSQLI_ASSOC);

    $result->free();
    $query->close();

    return $mentors;
}

function SearchbarMentorBrowsing(string $searchQuery): void
{
    ?>
    <form class="searchbar" method="get" action="browsing-system.php">
        <input
            class="search"
            id="mentor-search"
            name="search"
            type="search"
            aria-label="Search by name, career, or email"
            placeholder="Search mentors by name, career, or email..."
            value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
        >
        <button class="search button" type="submit">Search</button>
        <?php if ($searchQuery !== ''): ?>
            <a href="browsing-system.php">Clear</a>
        <?php endif; ?>
    </form>
    <?php
}
