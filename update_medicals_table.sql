-- 更新 medicals 資料表結構
-- 添加醫療記錄所需的欄位

USE clinic_system;

-- 添加預估骨齡欄位
ALTER TABLE medicals
ADD COLUMN estimated_bone_age DECIMAL(4,2) DEFAULT NULL COMMENT '預估骨齡' AFTER patient_id;

-- 添加父親身高欄位
ALTER TABLE medicals
ADD COLUMN father_height DECIMAL(5,1) DEFAULT NULL COMMENT '父親身高(cm)' AFTER estimated_bone_age;

-- 添加母親身高欄位
ALTER TABLE medicals
ADD COLUMN mother_height DECIMAL(5,1) DEFAULT NULL COMMENT '母親身高(cm)' AFTER father_height;

-- 添加基因身高欄位
ALTER TABLE medicals
ADD COLUMN genetic_height DECIMAL(5,1) DEFAULT NULL COMMENT '基因身高(cm)' AFTER mother_height;

-- 添加抽血報告檔案欄位
ALTER TABLE medicals
ADD COLUMN blood_test_file VARCHAR(255) DEFAULT NULL COMMENT '抽血報告檔案名稱' AFTER genetic_height;

-- 添加X光片檔案欄位
ALTER TABLE medicals
ADD COLUMN xray_file VARCHAR(255) DEFAULT NULL COMMENT 'X光片檔案名稱' AFTER blood_test_file;

-- 添加備註欄位
ALTER TABLE medicals
ADD COLUMN notes TEXT DEFAULT NULL COMMENT '病歷記錄/備註' AFTER xray_file;
