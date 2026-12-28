CREATE TABLE inventory (
    sku VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    available INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per marketplace order line. Only successful debits are committed.
CREATE TABLE sales (
    line_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    sku VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX by_product (sku, recorded_at)
) ENGINE=InnoDB;

INSERT INTO inventory (sku, available) VALUES ('SW-24', 5), ('AP-6', 2);
