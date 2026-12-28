-- PM IT 001 | Fresh MariaDB installations only. Existing sites must not replay this file.
-- Prerequisites: device_type, device, users (InnoDB, unsigned INT primary keys).
-- Apply database/pm_user_replies.sql after the portal_notifications table is available.
SET NAMES utf8mb4;

CREATE TABLE `pm_it_template_groups` (
  `pm_it_template_group_id` int(10) NOT NULL AUTO_INCREMENT,
  `svp_device_type_id` int(10) unsigned NOT NULL,
  `template_code` varchar(50) NOT NULL,
  `template_name` varchar(256) NOT NULL,
  `description` text NOT NULL,
  `status` enum('active','inactive') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pm_it_template_group_id`),
  UNIQUE KEY `uq_pm_template_code` (`template_code`),
  UNIQUE KEY `uq_pm_template_device_type` (`svp_device_type_id`),
  KEY `idx_device_type` (`svp_device_type_id`) USING BTREE,
  CONSTRAINT `fk_pm_template_group_device_type` FOREIGN KEY (`svp_device_type_id`) REFERENCES `device_type` (`svp_device_type_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_it_templates` (
  `pm_it_template_id` int(10) NOT NULL AUTO_INCREMENT,
  `pm_it_template_group_id` int(11) NOT NULL,
  `revision` varchar(50) NOT NULL,
  `frequency_days` int(11) NOT NULL,
  `effective_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `change_note` text NOT NULL,
  `status` enum('draft','published','retired') NOT NULL,
  `created_by` bigint(20) NOT NULL,
  `published_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pm_it_template_id`),
  UNIQUE KEY `idx_revision` (`revision`),
  KEY `fk_pm_templates_group` (`pm_it_template_group_id`),
  CONSTRAINT `fk_pm_templates_group` FOREIGN KEY (`pm_it_template_group_id`) REFERENCES `pm_it_template_groups` (`pm_it_template_group_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_it_templates_items` (
  `pm_it_template_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `pm_it_template_id` int(11) NOT NULL,
  `sequence_no` int(11) NOT NULL,
  `section_name` varchar(150) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `pm_it_name` varchar(255) NOT NULL,
  `inspection_method` text NOT NULL,
  `standard` text NOT NULL,
  `item_type` enum('checkbox','text','number','select','pass_fail') NOT NULL,
  `options_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`options_json`)),
  `is_required` tinyint(1) NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pm_it_template_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_schedule_batches` (
  `pm_schedule_batch_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'รหัสชุดแผน PM',
  `batch_no` varchar(50) NOT NULL COMMENT 'เลขที่ชุดแผน',
  `target_scope` enum('device_type','device') NOT NULL COMMENT 'device_type, device',
  `eq_device_type_id` int(10) unsigned DEFAULT NULL COMMENT 'Device Type เป้าหมาย',
  `eq_device_id` int(10) unsigned DEFAULT NULL COMMENT 'Device เป้าหมาย',
  `pm_it_template_id` int(11) NOT NULL COMMENT 'Template Revision ที่ใช้',
  `scheduled_date` date NOT NULL COMMENT 'วันที่วางแผน',
  `due_date` date NOT NULL COMMENT 'วันครบกำหนด',
  `created_by` bigint(20) NOT NULL COMMENT 'ผู้สร้างแผน',
  `status` enum('draft','scheduled','cancelled') NOT NULL DEFAULT 'draft' COMMENT 'draft, scheduled, cancelled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'วันที่แก้ไข',
  PRIMARY KEY (`pm_schedule_batch_id`),
  UNIQUE KEY `uk_batch_no` (`batch_no`),
  KEY `fk_batch_device_type` (`eq_device_type_id`),
  KEY `fk_batch_device` (`eq_device_id`),
  KEY `fk_batch_template` (`pm_it_template_id`),
  CONSTRAINT `fk_batch_device` FOREIGN KEY (`eq_device_id`) REFERENCES `device` (`svp_device_id`),
  CONSTRAINT `fk_batch_device_type` FOREIGN KEY (`eq_device_type_id`) REFERENCES `device_type` (`svp_device_type_id`),
  CONSTRAINT `fk_batch_template` FOREIGN KEY (`pm_it_template_id`) REFERENCES `pm_it_templates` (`pm_it_template_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_schedule_it` (
  `pm_schedule_it_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'รหัส Schedule',
  `pm_schedule_batch_id` int(11) NOT NULL COMMENT 'Batch',
  `eq_device_id` int(10) unsigned NOT NULL COMMENT 'อุปกรณ์',
  `assigned_to` bigint(20) DEFAULT NULL COMMENT 'ผู้รับผิดชอบเฉพาะเครื่อง',
  `scheduled_date` date NOT NULL COMMENT 'วันกำหนดตรวจ',
  `due_date` date NOT NULL COMMENT 'วันครบกำหนด',
  `status` enum('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending' COMMENT 'สถานะงาน',
  `started_at` datetime DEFAULT NULL COMMENT 'เวลาเริ่ม',
  `completed_at` datetime DEFAULT NULL COMMENT 'เวลาสิ้นสุด',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pm_schedule_it_id`),
  UNIQUE KEY `uk_batch_device` (`pm_schedule_batch_id`,`eq_device_id`),
  KEY `fk_schedule_it_device` (`eq_device_id`),
  CONSTRAINT `fk_schedule_it_batch` FOREIGN KEY (`pm_schedule_batch_id`) REFERENCES `pm_schedule_batches` (`pm_schedule_batch_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_schedule_it_device` FOREIGN KEY (`eq_device_id`) REFERENCES `device` (`svp_device_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_record_it` (
  `pm_record_it_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'รหัส Record',
  `record_no` varchar(50) NOT NULL COMMENT 'เลขที่เอกสาร',
  `pm_schedule_it_id` bigint(20) unsigned NOT NULL COMMENT 'Schedule ที่ตรวจ',
  `eq_device_id` int(10) unsigned NOT NULL COMMENT 'อุปกรณ์',
  `pm_it_templates_id` int(11) NOT NULL COMMENT 'Template Revision',
  `device_code_snapshot` varchar(100) NOT NULL COMMENT 'รหัสเครื่อง ณ วันตรวจ',
  `device_name_snapshot` varchar(255) NOT NULL COMMENT 'ชื่อเครื่อง ณ วันตรวจ',
  `device_type_snapshot` varchar(150) NOT NULL COMMENT 'ประเภทเครื่อง ณ วันตรวจ',
  `department_snapshot` varchar(150) NOT NULL COMMENT 'แผนก ณ วันตรวจ',
  `template_revision_snapshot` varchar(20) NOT NULL COMMENT 'Revision ที่ใช้',
  `inspector_id` bigint(20) NOT NULL COMMENT 'ผู้ตรวจ',
  `inspection_date` date NOT NULL COMMENT 'วันที่ตรวจ',
  `start_time` time DEFAULT NULL COMMENT 'เวลาเริ่ม',
  `end_time` time DEFAULT NULL COMMENT 'เวลาสิ้นสุด',
  `total_minutes` int(11) DEFAULT NULL COMMENT 'เวลารวม',
  `manager_id` bigint(20) DEFAULT NULL COMMENT 'ผู้จัดการ',
  `user_acknowledged_by` varchar(150) DEFAULT NULL COMMENT 'ผู้รับทราบ',
  `status` enum('draft','submitted','approved','rejected') NOT NULL DEFAULT 'draft' COMMENT 'สถานะเอกสาร',
  `approved_by` bigint(20) DEFAULT NULL COMMENT 'ผู้อนุมัติ',
  `approved_at` datetime DEFAULT NULL COMMENT 'วันอนุมัติ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'วันที่แก้ไข',
  PRIMARY KEY (`pm_record_it_id`),
  UNIQUE KEY `uk_record_no` (`record_no`),
  KEY `fk_record_it_schedule` (`pm_schedule_it_id`),
  KEY `fk_record_it_device` (`eq_device_id`),
  KEY `fk_record_it_template` (`pm_it_templates_id`),
  CONSTRAINT `fk_record_it_device` FOREIGN KEY (`eq_device_id`) REFERENCES `device` (`svp_device_id`),
  CONSTRAINT `fk_record_it_schedule` FOREIGN KEY (`pm_schedule_it_id`) REFERENCES `pm_schedule_it` (`pm_schedule_it_id`),
  CONSTRAINT `fk_record_it_template` FOREIGN KEY (`pm_it_templates_id`) REFERENCES `pm_it_templates` (`pm_it_template_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_record_items` (
  `pm_record_items_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'รหัสผลตรวจ',
  `pm_record_it_id` bigint(20) unsigned NOT NULL COMMENT 'เอกสาร PM',
  `pm_it_templates_items_id` int(11) NOT NULL COMMENT 'รายการต้นฉบับ',
  `topic_snapshot` varchar(255) NOT NULL COMMENT 'หัวข้อตรวจ',
  `section_snapshot` varchar(50) NOT NULL COMMENT 'หมวดหมู่',
  `method_snapshot` text NOT NULL COMMENT 'วิธีตรวจ',
  `standard_snapshot` text NOT NULL COMMENT 'มาตรฐาน',
  `presence_status` enum('present','absent') NOT NULL DEFAULT 'present' COMMENT 'present / absent',
  `result` enum('normal','abnormal','na') NOT NULL DEFAULT 'normal' COMMENT 'normal / abnormal / na',
  `detail` text DEFAULT NULL COMMENT 'รายละเอียด',
  `remark` text DEFAULT NULL COMMENT 'หมายเหตุ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง',
  PRIMARY KEY (`pm_record_items_id`),
  KEY `fk_record_items_record` (`pm_record_it_id`),
  KEY `fk_record_items_template_item` (`pm_it_templates_items_id`),
  CONSTRAINT `fk_record_items_record` FOREIGN KEY (`pm_record_it_id`) REFERENCES `pm_record_it` (`pm_record_it_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_record_items_template_item` FOREIGN KEY (`pm_it_templates_items_id`) REFERENCES `pm_it_templates_items` (`pm_it_template_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_operations` (
  `pm_operations_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'รหัส',
  `pm_record_it_id` bigint(20) unsigned NOT NULL COMMENT 'เอกสาร PM',
  `pm_it_name` varchar(255) NOT NULL COMMENT 'รายการ',
  `pm_it_detail` text DEFAULT NULL COMMENT 'รายละเอียด',
  `status` enum('completed','incomplete') NOT NULL DEFAULT 'incomplete' COMMENT 'completed / incomplete',
  `result` enum('normal','abnormal') DEFAULT NULL COMMENT 'normal / abnormal',
  `detail` text DEFAULT NULL COMMENT 'ผลการดำเนินงาน',
  `performed_by` bigint(20) DEFAULT NULL COMMENT 'ผู้ดำเนินการ',
  `performed_at` datetime DEFAULT NULL COMMENT 'วันที่ดำเนินการ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง',
  PRIMARY KEY (`pm_operations_id`),
  KEY `fk_operations_record` (`pm_record_it_id`),
  CONSTRAINT `fk_operations_record` FOREIGN KEY (`pm_record_it_id`) REFERENCES `pm_record_it` (`pm_record_it_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_attachments` (
  `pm_attachment_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'รหัส',
  `pm_record_it_id` bigint(20) unsigned NOT NULL COMMENT 'เอกสาร PM',
  `file_name` varchar(255) NOT NULL COMMENT 'ชื่อไฟล์',
  `file_path` varchar(500) NOT NULL COMMENT 'ตำแหน่งไฟล์',
  `mime_type` varchar(100) NOT NULL COMMENT 'ประเภทไฟล์',
  `file_size` bigint(20) NOT NULL COMMENT 'ขนาดไฟล์',
  `uploaded_by` bigint(20) NOT NULL COMMENT 'ผู้อัปโหลด',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่อัปโหลด',
  PRIMARY KEY (`pm_attachment_id`),
  KEY `fk_attachments_record` (`pm_record_it_id`),
  CONSTRAINT `fk_attachments_record` FOREIGN KEY (`pm_record_it_id`) REFERENCES `pm_record_it` (`pm_record_it_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pm_audit_logs` (
  `pm_audit_log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'รหัส',
  `entity_type` varchar(50) NOT NULL COMMENT 'ตารางหรือประเภทข้อมูล',
  `entity_id` bigint(20) NOT NULL COMMENT 'ID ของข้อมูล',
  `action` varchar(30) NOT NULL COMMENT 'create / update / approve / cancel',
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ข้อมูลเดิม' CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ข้อมูลใหม่' CHECK (json_valid(`new_values`)),
  `performed_by` int(10) unsigned NOT NULL COMMENT 'ผู้ดำเนินการ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่ดำเนินการ',
  PRIMARY KEY (`pm_audit_log_id`),
  KEY `fk_audit_logs_user` (`performed_by`),
  CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`svp_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
