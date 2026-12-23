ALTER TABLE bookings
    ADD COLUMN checked_in_at DATETIME NULL,
    ADD COLUMN completed_at DATETIME NULL,
    ADD COLUMN no_show_at DATETIME NULL;
