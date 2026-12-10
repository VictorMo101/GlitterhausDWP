USE GlitterHausDB;

-- Lists active movies together with their age-rating label.
CREATE VIEW view_active_movies AS
SELECT
    movies.movieId,
    movies.title,
    movies.durationMinutes,
    ageRatings.rating AS ageRating
FROM movies
LEFT JOIN ageRatings ON ageRatings.ageRatingId = movies.ageRatingId
WHERE movies.isActive = TRUE;

-- All active movies
SELECT * FROM view_active_movies;

-- Shows each screening with its movie title and auditorium name.
CREATE VIEW view_screening_details AS
SELECT
    screenings.screeningId,
    movies.title,
    auditoriums.name AS auditoriumName,
    screenings.startsAt,
    screenings.endsAt,
    screenings.ticketPrice
FROM screenings
INNER JOIN movies ON movies.movieId = screenings.movieId
INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId;


-- Screenings for one day
SELECT *
FROM view_screening_details
WHERE startsAt >= '2026-12-10' AND startsAt < '2026-12-11'
ORDER BY startsAt;


-- Screenings that haven't started yet.
CREATE VIEW view_upcoming_screenings AS
SELECT
    screenings.screeningId,
    movies.title,
    auditoriums.name AS auditoriumName,
    screenings.startsAt,
    screenings.ticketPrice
FROM screenings
INNER JOIN movies ON movies.movieId = screenings.movieId
INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId
WHERE screenings.startsAt > NOW();

-- Upcoming screenings
SELECT *
FROM view_upcoming_screenings;