CREATE TABLE IF NOT EXISTS dataset_catalog (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    department VARCHAR(100) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    updated_on DATE NOT NULL,
    description TEXT NOT NULL,
    fields JSON NOT NULL
);
CREATE TABLE IF NOT EXISTS dataset_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dataset_id INT NOT NULL,
    position INT UNSIGNED NOT NULL,
    payload JSON NOT NULL,
    FOREIGN KEY (dataset_id) REFERENCES dataset_catalog(id),
    UNIQUE KEY uq_dataset_position(dataset_id,position)
);
