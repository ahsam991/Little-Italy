-- 2.0.0 -> 2.0.1. BACK UP first, then run once in phpMyAdmin > SQL.
-- 1) Text values were stored in number columns, so salary records could not be saved on MySQL.
ALTER TABLE `employee_employment` MODIFY `salary_type` VARCHAR(255) NULL;
ALTER TABLE `salary_structures` MODIFY `salary_type` VARCHAR(255) NULL;
ALTER TABLE `salary_history` MODIFY `salary_type` VARCHAR(255) NULL;
ALTER TABLE `job_vacancies` MODIFY `salary_range` VARCHAR(255) NULL;
-- 2) Remove the platform-admin role from client businesses (only when a platform organisation exists).
DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id JOIN organisations o ON o.id=r.organisation_id
 WHERE r.slug='platform-super-admin' AND o.is_platform=0 AND EXISTS (SELECT 1 FROM (SELECT id FROM organisations WHERE is_platform=1) p);
DELETE rp FROM role_permissions rp JOIN roles r ON r.id=rp.role_id JOIN organisations o ON o.id=r.organisation_id
 WHERE r.slug='platform-super-admin' AND o.is_platform=0 AND EXISTS (SELECT 1 FROM (SELECT id FROM organisations WHERE is_platform=1) p);
DELETE r FROM roles r JOIN organisations o ON o.id=r.organisation_id
 WHERE r.slug='platform-super-admin' AND o.is_platform=0 AND EXISTS (SELECT 1 FROM (SELECT id FROM organisations WHERE is_platform=1) p);
