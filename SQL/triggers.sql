USE GlitterHausDB;

DELIMITER //

-- Admin cms already denies these, but these are here to also enforce the rules in the database.

-- Reject screenings where the end time is not after the start time.
DROP TRIGGER IF EXISTS trigger_check_screening_time//
CREATE TRIGGER trigger_check_screening_time
BEFORE INSERT ON screenings
FOR EACH ROW
BEGIN
    -- Check that the screening ends after it starts.
    IF NEW.endsAt <= NEW.startsAt THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Screening end time must be after its start time.';
    END IF;
END//

-- Reject screenings with a zero or negative ticket price.
DROP TRIGGER IF EXISTS trigger_check_ticket_price//
CREATE TRIGGER trigger_check_ticket_price
BEFORE INSERT ON screenings
FOR EACH ROW
BEGIN
    -- Reject ticket prices that are zero or negative.
    IF NEW.ticketPrice <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ticket price must be greater than zero.';
    END IF;
END//

DELIMITER ;
