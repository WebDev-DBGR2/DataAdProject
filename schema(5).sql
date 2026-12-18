USE db_stPeter;

CREATE VIEW view_plans
AS
SELECT
a.id,
b.email,
a.planholder_id
FROM carts a
INNER JOIN planholders b
ON a.planholder_id = b.id;

SELECT * FROM view_plans
WHERE planholder_id = 4;

CREATE TABLE IF NOT EXISTS logging_roles (
audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
role_id BIGINT NOT NULL,
role VARCHAR(255) NOT NULL,
updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
action VARCHAR(50) NOT NULL
);

DELIMITER $$

CREATE TRIGGER role_inserted
AFTER INSERT
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(NEW.id, NEW.role, NOW(), 'INSERT');
END $$

CREATE TRIGGER role_deleted
AFTER DELETE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(OLD.id, OLD.role, NOW(), 'DELETE');
END $$

CREATE TRIGGER role_updated
AFTER UPDATE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(NEW.id, NEW.role, NOW(), 'UPDATE');
END $$

CREATE TRIGGER before_role_insert
BEFORE INSERT
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(NEW.id, NEW.role, NOW(), 'WILL INSERT');
END $$

CREATE TRIGGER before_role_delete
BEFORE DELETE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(OLD.id, OLD.role, NOW(), 'WILL DELETE');
END $$

CREATE TRIGGER before_role_update
BEFORE UPDATE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(OLD.id, OLD.role, CURRENT_TIMESTAMP(), 'WILL UPDATE');
END $$

CREATE PROCEDURE exception_handling (
IN p_role_id BIGINT,
IN p_role VARCHAR(255)
)
BEGIN
DECLARE EXIT HANDLER FOR SQLEXCEPTION
BEGIN
SELECT
'ERROR: Unable to add roles.'
AS Error_Message;
END;

INSERT INTO roles
(id, role)
VALUES
(p_role_id, p_role);

SELECT
'Role Added Successfully.'
AS Success_Message;
END $$

CREATE PROCEDURE amount_procedure(IN p_amount DECIMAL(10,2))
BEGIN
SELECT * FROM contracts
WHERE amount = p_amount
ORDER BY id;
END $$

CREATE PROCEDURE created_procedure()
BEGIN
SELECT * FROM contracts
WHERE TIMESTAMPDIFF(YEAR, updated_at, CURDATE()) <= 20
ORDER BY id DESC;
END $$

CREATE PROCEDURE total_amount(OUT p_amount DECIMAL (10, 2))
BEGIN
SELECT SUM(amount)
INTO p_amount
FROM contracts;
END $$

DELIMITER ;

CALL amount_procedure(3000);

CALL created_procedure();

CALL total_amount(@totalAmount);
SELECT @totalAmount AS 'Sum of Total Amount';

-- SELECT * FROM planholders;
SELECT * FROM roles;
SELECT * FROM logging_roles;

INSERT INTO roles (role) VALUES ('Cades');

DELETE FROM roles WHERE id = 4;

UPDATE `roles` SET id = 15, role = 'Karlo' WHERE id = 5;
UPDATE `contracts` SET amount = '3000' WHERE id = 1;

CALL exception_handling(
3,
'Allen'
);
