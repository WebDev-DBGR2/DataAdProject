USE defaultdb;
SHOW CREATE TABLE logging_roles;
SHOW FULL TABLES WHERE Table_type = 'VIEW';
SHOW TRIGGERS;
SHOW COLUMNS FROM plans;
SHOW TABLES;
SELECT TABLE_NAME AS view_name, VIEW_DEFINITION
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = 'deafultdb'
ORDER BY TABLE_NAME;
SHOW CREATE VIEW view_plans;
SELECT * FROM roles;
SELECT * FROM staffs;
SELECT * FROM planholders;
SELECT * FROM beneficiaries;
SELECT * FROM carts;
SELECT * FROM plans;
SELECT * FROM logging_roles;
SELECT * FROM barangays;
SELECT * FROM cities;
SELECT * FROM provinces;
ALTER TABLE `plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);
ALTER TABLE `provinces`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `barangays`
  ADD PRIMARY KEY (`id`),
  ADD KEY `city_id` (`city_id`);
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `province_id` (`province_id`);
ALTER TABLE `beneficiaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `planholder_id` (`planholder_id`),
  ADD KEY `province_id` (`province_id`),
  ADD KEY `city_id` (`city_id`),
  ADD KEY `barangay_id` (`barangay_id`);
ALTER TABLE `planholders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `province_id` (`province_id`),
  ADD KEY `city_id` (`city_id`),
  ADD KEY `barangay_id` (`barangay_id`);
ALTER TABLE `barangays`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=682;
ALTER TABLE `beneficiaries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
ALTER TABLE `cities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;
ALTER TABLE `planholders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
ALTER TABLE `provinces`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role` (`role`);
ALTER TABLE `staffs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
ALTER TABLE `staffs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `planholder_id` (`planholder_id`),
  ADD KEY `plan_id` (`plan_id`);
ALTER TABLE `carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

DELIMITER //

CREATE TRIGGER role_inserted
AFTER INSERT
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(NEW.id, NEW.role, NOW(), 'INSERT');
END //

CREATE TRIGGER role_deleted
AFTER DELETE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(OLD.id, OLD.role, NOW(), 'DELETE');
END //

CREATE TRIGGER role_updated
AFTER UPDATE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(NEW.id, NEW.role, NOW(), 'UPDATE');
END //

CREATE TRIGGER before_role_insert
BEFORE INSERT
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(NEW.id, NEW.role, NOW(), 'WILL INSERT');
END //

CREATE TRIGGER before_role_delete
BEFORE DELETE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(OLD.id, OLD.role, NOW(), 'WILL DELETE');
END //

CREATE TRIGGER before_role_update
BEFORE UPDATE
ON roles
FOR EACH ROW
BEGIN
INSERT INTO logging_roles
(role_id, role, updated_at, action)
VALUES
(OLD.id, OLD.role, CURRENT_TIMESTAMP(), 'WILL UPDATE');
END //

CREATE PROCEDURE add_role (
IN p_role VARCHAR(100)
)
BEGIN
DECLARE EXIT HANDLER FOR 1062
BEGIN
SELECT 0 AS status,
'That role already exists.'
AS message;
END;
DECLARE EXIT HANDLER FOR SQLEXCEPTION
BEGIN
SELECT 0 AS status, 'ERROR: Unable to add roles. Please try again.'
AS message;
END;

INSERT INTO roles
(role)
VALUES
(TRIM(p_role));

SELECT 1 AS status,
'Role Added Successfully.'
AS message, LAST_INSERT_ID() AS role_id;
END //

CREATE PROCEDURE update_role (
IN p_id INT,
IN p_role VARCHAR(100)
)
BEGIN
DECLARE EXIT HANDLER FOR 1062
BEGIN
SELECT 0 AS status,
'That role name is already used.'
AS message;
END;
DECLARE EXIT HANDLER FOR SQLEXCEPTION
BEGIN
SELECT 0 AS status, 'ERROR: Unable to update the role. Please try again.'
AS message;
END;

IF NOT EXISTS (SELECT 1 FROM roles WHERE id = p_id) THEN
SELECT 0 AS status, 'That role no longer exists.' AS message;

ELSE UPDATE roles SET role = TRIM(p_role)
WHERE id = p_id;
SELECT 1 AS status, 'The role was updated.' AS message;

END IF;
END //

CREATE PROCEDURE amount_procedure(IN p_amount DECIMAL(10,2))
BEGIN
SELECT * FROM carts
WHERE monthly_amount = p_amount
ORDER BY id;
END //

CREATE PROCEDURE created_procedure()
BEGIN
SELECT * FROM planholders
WHERE TIMESTAMPDIFF(YEAR, created_at, CURDATE()) <= 20
ORDER BY id DESC;
END //

DELIMITER ;

CREATE VIEW view_carts
AS
SELECT
a.id,
b.email,
a.planholder_id,
c.name AS plan_name,
c.material,
a.term_years,
a.quantity,
a.monthly_amount,
a.status
FROM carts a
INNER JOIN planholders b
ON a.planholder_id = b.id
LEFT JOIN plans c
ON c.id = a.plan_id;

SELECT * FROM view_carts
WHERE planholder_id = 4;

CALL amount_procedure(3000);

CALL created_procedure();

SELECT * FROM planholders;
SELECT * FROM roles;
SELECT * FROM carts;
SELECT * FROM plans;
SELECT * FROM logging_roles;

INSERT INTO roles (role) VALUES ('Demo');

DELETE FROM roles WHERE id = 4;

UPDATE `roles` SET id = 15, role = 'Demo Updated' WHERE id = 5;
UPDATE `carts` SET monthly_amount = '3000' WHERE id = 1;

CALL exception_handling(
3,
'TestRole'
);

DESCRIBE logging_roles;

ALTER TABLE `logging_roles`
  MODIFY `audit_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `logging_roles`
  ADD PRIMARY KEY (`audit_id`);
