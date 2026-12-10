<?php
$pageTitle = 'Manage movies - Glitterhaus Cinema';
require __DIR__ . '/../partials/header.php';
?>
<section class="page-heading">
    <a href="index.php?page=admin" class="button-small">&larr; Back to Admin Dashboard</a>
    <h1>Manage movies</h1>
</section>

<?php if (!empty($adminMovieMessage)): ?>
    <p class="alert"><?= htmlspecialchars($adminMovieMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<section class="admin-news-section">
    <h2>Add a movie</h2>
    <form action="index.php?page=adminMovie"
          method="post"
          enctype="multipart/form-data"
          class="movie-admin-form movie-admin-create-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">

        <div class="movie-admin-fields-grid">
            <div class="movie-admin-field">
                <label for="create-movie-title">Title</label>
                <input id="create-movie-title" name="title" type="text" maxlength="150" required>
            </div>

            <div class="movie-admin-field">
                <label for="create-movie-duration">Duration (minutes)</label>
                <input id="create-movie-duration"
                       name="durationMinutes"
                       type="number"
                       min="1"
                       step="1"
                       required>
            </div>

            <div class="movie-admin-field">
                <label for="create-movie-age-rating">Age rating</label>
                <select id="create-movie-age-rating" name="ageRatingId" required>
                    <option value="">Select an age rating</option>
                    <?php foreach ($ageRatings as $ageRating): ?>
                        <option value="<?= (int) $ageRating['ageRatingId'] ?>">
                            <?= htmlspecialchars($ageRating['rating'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="movie-admin-field movie-admin-field--wide">
                <label for="create-movie-description">Description</label>
                <textarea id="create-movie-description" name="description" rows="3"></textarea>
            </div>
        </div>

        <div class="movie-admin-create-extras">
            <div class="movie-admin-field">
                <label for="create-movie-poster">Poster (optional, max 5 MB)</label>
                <input id="create-movie-poster"
                       name="posterFile"
                       type="file"
                       accept="image/jpeg,image/png,image/gif,image/webp">
            </div>

            <div class="movie-admin-field movie-genre-picker" data-movie-genre-picker>
                <label for="create-movie-genres">Genres</label>
                <select id="create-movie-genres" data-genre-select>
                    <option value="">Select a genre</option>
                    <?php foreach ($genres as $genre): ?>
                        <option value="<?= (int) $genre['genreId'] ?>">
                            <?= htmlspecialchars($genre['genreName'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="movie-selected-genres" data-selected-genres></div>
            </div>
        </div>

        <h3>Initial screenings</h3>
        <div class="screening-schedule-grid">
            <div class="screening-field">
                <label for="create-screening-start-date">Start date</label>
                <input id="create-screening-start-date"
                       name="startDate"
                       type="date"
                       min="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                       value="<?= htmlspecialchars((new DateTimeImmutable('tomorrow'))->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                       required>
            </div>

            <fieldset class="screening-choice-group">
                <legend>Schedule length</legend>
                <div class="screening-pills">
                    <?php foreach ([1, 2, 3] as $weeks): ?>
                        <label class="screening-pill">
                            <input id="create-screening-weeks-<?= $weeks ?>"
                                   name="weeks"
                                   type="radio"
                                   value="<?= $weeks ?>"
                                   <?= $weeks === 1 ? 'checked' : '' ?>
                                   required>
                            <span><?= $weeks ?> <?= $weeks === 1 ? 'week' : 'weeks' ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="screening-choice-group screening-choice-group--wide">
                <legend>Weekdays</legend>
                <div class="screening-pills">
                    <?php foreach ([
                        1 => 'Mon',
                        2 => 'Tue',
                        3 => 'Wed',
                        4 => 'Thu',
                        5 => 'Fri',
                        6 => 'Sat',
                        7 => 'Sun'
                    ] as $weekday => $weekdayName): ?>
                        <label class="screening-pill">
                            <input id="create-screening-weekday-<?= $weekday ?>"
                                   name="weekdays[]"
                                   type="checkbox"
                                   value="<?= $weekday ?>"
                                   <?= $weekday <= 5 ? 'checked' : '' ?>>
                            <span><?= htmlspecialchars($weekdayName, ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="screening-choice-group">
                <legend>Showings per day</legend>
                <div class="screening-pills">
                    <?php for ($showings = 1; $showings <= count($screeningSlots); $showings++): ?>
                        <label class="screening-pill">
                            <input id="create-screening-showings-<?= $showings ?>"
                                   name="showingsPerDay"
                                   type="radio"
                                   value="<?= $showings ?>"
                                   <?= $showings === 1 ? 'checked' : '' ?>
                                   required>
                            <span><?= $showings ?></span>
                        </label>
                    <?php endfor; ?>
                </div>
            </fieldset>

            <div class="screening-field">
                <label for="create-screening-auditorium-type">Auditorium type</label>
                <select id="create-screening-auditorium-type" name="auditoriumTypeId" required>
                    <option value="">Select a type</option>
                    <?php foreach ($auditoriumTypes as $auditoriumType): ?>
                        <option value="<?= (int) $auditoriumType['auditoriumTypeId'] ?>">
                            <?= htmlspecialchars($auditoriumType['auditoriumTypeName'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="screening-field">
                <label for="create-screening-ticket-price">Ticket price</label>
                <input id="create-screening-ticket-price"
                       name="ticketPrice"
                       type="number"
                       min="0.01"
                       max="999999.99"
                       step="0.01"
                       value="10.00"
                       required>
            </div>
        </div>
        <p class="screening-slot-note">
            Available start times: <?= htmlspecialchars(implode(', ', $screeningSlots), ENT_QUOTES, 'UTF-8') ?>
        </p>

        <button class="button movie-admin-submit" type="submit">Add movie</button>
    </form>
</section>

<section class="admin-news-section">
    <h2>Existing movies</h2>
    <form class="movie-search-form" action="index.php" method="get">
        <input type="hidden" name="page" value="adminMovie">
        <label class="movie-search-label" for="admin-movie-search">
            Search movies by title
            <input id="admin-movie-search" name="search" type="search" maxlength="150"
                   value="<?= htmlspecialchars($searchTitle, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Enter a movie title">
        </label>
        <div class="movie-search-actions">
            <button class="button" type="submit">Search</button>
            <?php if ($searchTitle !== ''): ?>
                <a href="index.php?page=adminMovie">Clear</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if (empty($movies)): ?>
        <p class="empty-state">
            <?php if ($searchTitle !== ''): ?>
                No movies match "<?= htmlspecialchars($searchTitle, ENT_QUOTES, 'UTF-8') ?>".
            <?php else: ?>
                No movies exist yet.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <?php foreach ($movies as $movie): ?>
            <?php $selectedGenreIds = array_map('intval', $movie['genreIds']); ?>
            <?php $movieFormId = 'movie-edit-' . (int) $movie['movieId']; ?>
            <article class="movie-admin-card">
                <form id="<?= htmlspecialchars($movieFormId, ENT_QUOTES, 'UTF-8') ?>"
                      action="index.php?page=adminMovie"
                      method="post"
                      enctype="multipart/form-data"
                      class="movie-admin-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="movieId" value="<?= (int) $movie['movieId'] ?>">

                    <div class="movie-admin-edit-grid">
                        <div class="movie-admin-poster-column">
                            <?php if (!empty($movie['posterUrl'])): ?>
                                <div class="poster-wrap movie-admin-poster">
                                    <img src="<?= htmlspecialchars($movie['posterUrl'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="Poster for <?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            <?php else: ?>
                                <div class="poster-wrap movie-admin-poster movie-admin-poster--empty">
                                    <span>No poster</span>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($movie['posterUrl'])): ?>
                                <label class="news-admin-remove-image">
                                    <input type="checkbox" name="removePoster" value="1">
                                    Remove current poster
                                </label>
                            <?php endif; ?>

                            <label for="movie-poster-<?= (int) $movie['movieId'] ?>">Upload a new poster</label>
                            <input id="movie-poster-<?= (int) $movie['movieId'] ?>"
                                   name="posterFile"
                                   type="file"
                                   accept="image/jpeg,image/png,image/gif,image/webp">
                        </div>

                        <div class="movie-admin-fields">
                            <div class="movie-admin-summary">
                                <h3><?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="movie-meta">
                                    <?= (int) $movie['durationMinutes'] ?> min
                                    <?php if (!empty($movie['ageRating'])): ?>
                                        · Rated <?= htmlspecialchars($movie['ageRating'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                    · <?= !empty($movie['isActive']) ? 'Active' : 'Inactive' ?>
                                </p>
                            </div>

                            <div class="movie-admin-fields-grid">
                                <div class="movie-admin-field">
                                    <label for="movie-title-<?= (int) $movie['movieId'] ?>">Title</label>
                                    <input id="movie-title-<?= (int) $movie['movieId'] ?>"
                                           name="title"
                                           type="text"
                                           maxlength="150"
                                           value="<?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?>"
                                           required>
                                </div>

                                <div class="movie-admin-field">
                                    <label for="movie-duration-<?= (int) $movie['movieId'] ?>">Duration (min)</label>
                                    <input id="movie-duration-<?= (int) $movie['movieId'] ?>"
                                           name="durationMinutes"
                                           type="number"
                                           min="1"
                                           step="1"
                                           value="<?= (int) $movie['durationMinutes'] ?>"
                                           required>
                                </div>

                                <div class="movie-admin-field">
                                    <label for="movie-age-rating-<?= (int) $movie['movieId'] ?>">Age rating</label>
                                    <select id="movie-age-rating-<?= (int) $movie['movieId'] ?>"
                                            name="ageRatingId"
                                            required>
                                        <option value="">Select a rating</option>
                                        <?php foreach ($ageRatings as $ageRating): ?>
                                            <option value="<?= (int) $ageRating['ageRatingId'] ?>"
                                                <?= (int) $movie['ageRatingId'] === (int) $ageRating['ageRatingId'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($ageRating['rating'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="movie-admin-field movie-admin-field--wide">
                                    <label for="movie-description-<?= (int) $movie['movieId'] ?>">Description</label>
                                    <textarea id="movie-description-<?= (int) $movie['movieId'] ?>"
                                              name="description"
                                              rows="3"><?= htmlspecialchars($movie['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="movie-admin-field movie-admin-field--wide movie-genre-picker"
                                     data-movie-genre-picker>
                                    <label for="movie-genres-<?= (int) $movie['movieId'] ?>">Genres</label>
                                    <select id="movie-genres-<?= (int) $movie['movieId'] ?>"
                                            data-genre-select>
                                        <option value="">Select a genre</option>
                                        <?php foreach ($genres as $genre): ?>
                                            <option value="<?= (int) $genre['genreId'] ?>">
                                                <?= htmlspecialchars($genre['genreName'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="movie-selected-genres" data-selected-genres>
                                        <?php foreach ($genres as $genre): ?>
                                            <?php if (in_array((int) $genre['genreId'], $selectedGenreIds, true)): ?>
                                                <span class="movie-genre-chip-wrap" data-genre-chip>
                                                    <input type="hidden"
                                                           name="genreIds[]"
                                                           value="<?= (int) $genre['genreId'] ?>">
                                                    <button class="movie-genre-chip"
                                                            type="button"
                                                            data-remove-genre
                                                            aria-label="Remove <?= htmlspecialchars($genre['genreName'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($genre['genreName'], ENT_QUOTES, 'UTF-8') ?>
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </span>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="movie-admin-actions">
                    <button class="button" type="submit" form="<?= htmlspecialchars($movieFormId, ENT_QUOTES, 'UTF-8') ?>">Save changes</button>

                    <form action="index.php?page=adminMovie"
                          method="post"
                          class="news-delete-form movie-admin-action-form"
                          onsubmit="return confirm('Delete this movie? Its screenings, bookings, and booked seats will also be deleted.');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="movieId" value="<?= (int) $movie['movieId'] ?>">
                        <button class="button button-danger" type="submit">Delete</button>
                    </form>

                    <form action="index.php?page=adminMovie"
                          method="post"
                          class="movie-admin-action-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="toggleActive">
                        <input type="hidden" name="movieId" value="<?= (int) $movie['movieId'] ?>">
                        <input type="hidden" name="isActive" value="<?= !empty($movie['isActive']) ? 0 : 1 ?>">
                        <button class="button" type="submit">
                            <?= !empty($movie['isActive']) ? 'Deactivate' : 'Activate' ?>
                        </button>
                    </form>
                </div>

                <details class="movie-screenings">
                    <summary>Manage screenings</summary>
                    <h3>Schedule screenings</h3>
                    <?php if (!empty($movie['isActive'])): ?>
                        <form action="index.php?page=adminMovie"
                              method="post"
                              class="screening-schedule-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="scheduleScreenings">
                            <input type="hidden" name="movieId" value="<?= (int) $movie['movieId'] ?>">

                            <div class="screening-schedule-grid">
                                <div class="screening-field">
                                    <label for="screening-start-date-<?= (int) $movie['movieId'] ?>">Start date</label>
                                    <input id="screening-start-date-<?= (int) $movie['movieId'] ?>"
                                           name="startDate"
                                           type="date"
                                           value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                                           required>
                                </div>

                                <fieldset class="screening-choice-group">
                                    <legend>Schedule length</legend>
                                    <div class="screening-pills">
                                        <?php foreach ([1, 2, 3] as $weeks): ?>
                                            <label class="screening-pill">
                                                <input id="screening-weeks-<?= (int) $movie['movieId'] ?>-<?= $weeks ?>"
                                                       name="weeks"
                                                       type="radio"
                                                       value="<?= $weeks ?>"
                                                       <?= $weeks === 1 ? 'checked' : '' ?>
                                                       required>
                                                <span><?= $weeks ?> <?= $weeks === 1 ? 'week' : 'weeks' ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </fieldset>

                                <fieldset class="screening-choice-group screening-choice-group--wide">
                                    <legend>Weekdays</legend>
                                    <div class="screening-pills">
                                        <?php foreach ([
                                            1 => 'Mon',
                                            2 => 'Tue',
                                            3 => 'Wed',
                                            4 => 'Thu',
                                            5 => 'Fri',
                                            6 => 'Sat',
                                            7 => 'Sun'
                                        ] as $weekday => $weekdayName): ?>
                                            <label class="screening-pill">
                                                <input id="screening-weekday-<?= (int) $movie['movieId'] ?>-<?= $weekday ?>"
                                                       name="weekdays[]"
                                                       type="checkbox"
                                                       value="<?= $weekday ?>"
                                                       <?= $weekday <= 5 ? 'checked' : '' ?>>
                                                <span><?= htmlspecialchars($weekdayName, ENT_QUOTES, 'UTF-8') ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </fieldset>

                                <fieldset class="screening-choice-group">
                                    <legend>Showings per day</legend>
                                    <div class="screening-pills">
                                        <?php for ($showings = 1; $showings <= count($screeningSlots); $showings++): ?>
                                            <label class="screening-pill">
                                                <input id="screening-showings-<?= (int) $movie['movieId'] ?>-<?= $showings ?>"
                                                       name="showingsPerDay"
                                                       type="radio"
                                                       value="<?= $showings ?>"
                                                       <?= $showings === 1 ? 'checked' : '' ?>
                                                       required>
                                                <span><?= $showings ?></span>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </fieldset>

                                <div class="screening-field">
                                    <label for="screening-auditorium-type-<?= (int) $movie['movieId'] ?>">Auditorium type</label>
                                    <select id="screening-auditorium-type-<?= (int) $movie['movieId'] ?>"
                                            name="auditoriumTypeId"
                                            required>
                                        <option value="">Select a type</option>
                                        <?php foreach ($auditoriumTypes as $auditoriumType): ?>
                                            <option value="<?= (int) $auditoriumType['auditoriumTypeId'] ?>">
                                                <?= htmlspecialchars($auditoriumType['auditoriumTypeName'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="screening-field">
                                    <label for="screening-ticket-price-<?= (int) $movie['movieId'] ?>">Ticket price</label>
                                    <input id="screening-ticket-price-<?= (int) $movie['movieId'] ?>"
                                           name="ticketPrice"
                                           type="number"
                                           min="0.01"
                                           max="999999.99"
                                           step="0.01"
                                           value="10.00"
                                           required>
                                </div>
                            </div>

                            <p class="screening-slot-note">
                                Available start times: <?= htmlspecialchars(implode(', ', $screeningSlots), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <button class="button" type="submit">Schedule screenings</button>
                        </form>
                    <?php else: ?>
                        <p class="empty-state">Activate this movie to schedule screenings.</p>
                    <?php endif; ?>

                    <div class="upcoming-screenings">
                        <h4>All screenings</h4>
                        <?php if (empty($movie['screenings'])): ?>
                            <p class="empty-state">No screenings.</p>
                        <?php else: ?>
                            <div class="screening-list">
                                <?php foreach ($movie['screenings'] as $screening): ?>
                                    <?php
                                    $screeningStart = new DateTimeImmutable($screening['startsAt']);
                                    $screeningEnd = new DateTimeImmutable($screening['endsAt']);
                                    ?>
                                    <article class="screening-row">
                                        <div class="screening-row-details">
                                            <time datetime="<?= htmlspecialchars($screening['startsAt'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($screeningStart->format('D, M j, Y'), ENT_QUOTES, 'UTF-8') ?>
                                                · <?= htmlspecialchars($screeningStart->format('H:i'), ENT_QUOTES, 'UTF-8') ?>
                                                – <?= htmlspecialchars($screeningEnd->format('H:i'), ENT_QUOTES, 'UTF-8') ?>
                                            </time>
                                            <span><?= htmlspecialchars($screening['auditoriumName'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span><?= (int) $screening['bookingCount'] ?> bookings</span>
                                        </div>

                                        <form action="index.php?page=adminMovie"
                                              method="post"
                                              onsubmit="return confirm('Delete this screening? Its bookings and booked seats will also be deleted.');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="deleteScreening">
                                            <input type="hidden" name="screeningId" value="<?= (int) $screening['screeningId'] ?>">
                                            <button class="button button-danger" type="submit">Delete</button>
                                        </form>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<script src="assets/adminMovie.js" defer></script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
