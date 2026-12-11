-- The admin can close card creation for a single day (existing cards stay editable until the meeting is locked).

ALTER TABLE days ADD COLUMN cards_closed TINYINT(1) NOT NULL DEFAULT 0 AFTER free_image_file;
