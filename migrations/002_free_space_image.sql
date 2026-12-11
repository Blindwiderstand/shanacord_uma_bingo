-- Optional image for the free centre square, per day (copied together with the objectives).

ALTER TABLE days ADD COLUMN free_image_file VARCHAR(100) NULL AFTER day_number;
