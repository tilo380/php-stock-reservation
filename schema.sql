CREATE TABLE inventory (
    sku VARBINARY(64) PRIMARY KEY,
    available INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE reservations (
    event_id VARBINARY(128) PRIMARY KEY,
    sku VARBINARY(64) NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0)
) ENGINE=InnoDB;
