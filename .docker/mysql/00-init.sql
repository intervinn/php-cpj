DROP TABLE IF EXISTS countries;

CREATE TABLE countries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    square INT,
    population INT,
    iso_numeric VARCHAR(3),
    short_name VARCHAR(255),
    full_name VARCHAR(255),
    iso_alpha2 VARCHAR(2),
    iso_alpha3 VARCHAR(3)
);