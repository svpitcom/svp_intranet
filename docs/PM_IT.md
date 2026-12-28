# PM IT workflow

เข้าใช้งานที่ `/pm-it` หรือเมนู **PM อุปกรณ์ IT → จัดการงาน PM IT**

โมดูลนี้ใช้ 10 ตารางแยกจาก `PmRecord` และ `PmSchedule` เดิม

## ติดตั้ง PM IT บน MariaDB

- เครื่องที่มี 10 ตารางและระบบตอบรับพร้อมแล้วใช้โค้ดนี้ได้ทันที ห้ามรันไฟล์สร้างตารางซ้ำ
- เครื่องใหม่ต้องมีทะเบียน `device_type`, `device`, `users` และ `portal_notifications` ของ Intranet ก่อน ใช้ InnoDB และคีย์ทะเบียนแบบ INT UNSIGNED
- ขั้นที่ 1 เลือกฐานข้อมูลปลายทางแล้วนำเข้า `database/pm_mould.sql` สำหรับสร้างตาราง PM IT เปล่าเท่านั้น
- ขั้นที่ 2 นำเข้า `database/pm_user_replies.sql` สำหรับคอลัมน์แจ้งเตือนและตอบรับ
- ทดสอบการติดตั้งด้วย `php tests/pm_it_workflow.php --mysql --install` บนฐานชั่วคราวที่คัดลอกเฉพาะโครงสร้างทะเบียนและการแจ้งเตือน

## ลงผลย้อนหลัง

เปิดงานตรวจ PM ที่ยังรอตรวจ เลือก **ลงผลย้อนหลัง** ระบุวันที่ตรวจจริง แล้วกด **เปิดแบบตรวจตามวันที่** ระบบใช้ Revision ที่เผยแพร่และมีผลในวันนั้น โดยคงวันนัดและเวลาเปิดงานจริงไว้ หากไม่พบ Revision ที่ตรงกัน ระบบจะไม่เปิดงาน

กรอกเวลาเริ่มและสิ้นสุดจริงในวันเดียวกันก่อนส่งผล ตรวจชื่อผู้รับแจ้งเตือนซึ่งอ้างอิงผู้ถือครองปัจจุบัน แบบตรวจที่เปิดแล้วแก้วันที่ได้ภายในช่วง Revision เดิมเท่านั้น ระบบไม่เปลี่ยน Checklist ของงานที่เปิดไว้หรือย้ายผลเก่าไปยัง Revision อื่น

## ขั้นตอนใช้งาน

1. สร้างกลุ่มแบบฟอร์ม โดยเลือก Device Type หนึ่งประเภทต่อหนึ่งกลุ่ม
2. สร้าง Template Revision เป็น Draft กรอกความถี่ วันเริ่มใช้ และวันสิ้นสุด
3. เพิ่ม Checklist ระบุวิธีตรวจ เกณฑ์ รูปแบบคำตอบ และข้อบังคับตรวจ
4. ตรวจสอบ Template และ Publish ช่วงวันของ Published Revision ในกลุ่มเดียวกันต้องไม่ทับกัน
5. สร้างแผน PM เลือกอุปกรณ์ทั้งประเภทหรืออุปกรณ์หนึ่งรายการ ระบบสร้างงานรายอุปกรณ์พร้อมกันใน transaction เดียว ข้ามอุปกรณ์ปิดใช้งาน และไม่ให้สร้างงานซ้ำอุปกรณ์/วัน
6. ผู้ตรวจเริ่มงานตามนัดหรือกด “เริ่มตรวจก่อนกำหนด” แล้วยืนยันวันนัด ระบบเก็บวันนัดและวันครบกำหนดเดิม บันทึกวันที่ตรวจจริง และใช้ Published Revision ที่มีผลในวันเปิดตรวจเพื่อสร้าง Snapshot ของหัวข้อ วิธีตรวจ เกณฑ์ ประเภทคำตอบ ตัวเลือก และข้อบังคับ
7. บันทึกฉบับร่าง ผลผิดปกติจะสร้างงานแก้ไขให้โดยอัตโนมัติ ต้องระบุเหตุผลสำหรับผลไม่ผ่าน/N/A
8. บันทึกงานแก้ไขให้เสร็จ ผลแก้ไขต้องผ่าน และแนบหลักฐาน JPEG/PNG/PDF ก่อนส่งปิดงาน หากเปลี่ยนรายละเอียดปัญหาหลังแก้ไข ระบบเปิดงานแก้ไขเดิมอีกครั้ง
9. ส่งผลตรวจ ผู้ดูแลระบบหรือผู้จัดการ IT อนุมัติเพื่อปิดงาน หรือส่งกลับพร้อมเหตุผล หลังส่งผลแล้วแก้ไขไม่ได้จนกว่าจะถูกส่งกลับ
10. ดูประวัติผลตรวจและ Audit Log หรือ Export Excel

ความถี่เป็นข้อมูลของแบบฟอร์ม การสร้างแผนแต่ละรอบทำผ่านหน้าสร้างแผน ไม่มี background job สร้างแผนซ้ำโดยอัตโนมัติ

หน้ากลุ่มแบบฟอร์มมีปุ่มลบสำหรับผู้ดูแลระบบและผู้จัดการ IT โดยลบกลุ่มพร้อม Revision และหัวข้อตรวจภายในได้เมื่อยังไม่มีแผน PM หรือผลตรวจอ้างอิง หากมีประวัติแล้วระบบจะปฏิเสธการลบ ให้ใช้ปุ่มแก้ไขเพื่อปิดใช้งานแทน การลบทั้งกลุ่มเป็น transaction เดียวและบันทึก Audit Log

ผู้ดูแลระบบและผู้จัดการ IT สามารถเพิ่ม แก้ไข และลบหัวข้อ Checklist ในหน้าเดิมได้ทุกสถานะของ Revision โดยไม่ต้องคัดลอก Revision ใหม่ การเปลี่ยนแปลงใช้กับงานตรวจที่เริ่มภายหลัง ส่วนงานที่เริ่มแล้วใช้ Snapshot เดิม การลบหัวข้อที่ยังไม่มีผลตรวจจะลบถาวร หากมีผลตรวจอ้างอิงจะปิดใช้งานและเก็บรายการไว้รักษาประวัติ ทุกการเปลี่ยนแปลงบันทึก Audit Log หากลบหรือปิดทุกหัวข้อ ต้องเพิ่มหัวข้อที่ใช้งานก่อนเริ่มงานตรวจใหม่

## Model และ Controller

| ตาราง | Model | Controller |
| --- | --- | --- |
| pm_it_template_groups | PmITTemplateGroup | PmITTemplateGroupController |
| pm_it_templates | PmITTemplate | PmITTemplateController |
| pm_it_templates_items | PmITTemplateItem | PmITTemplateItemController |
| pm_schedule_batches | PmScheduleBatch | PmScheduleBatchController |
| pm_schedule_it | PmScheduleIT | PmScheduleITController |
| pm_record_it | PmRecordIT | PmRecordITController |
| pm_record_items | PmRecordItem | PmRecordItemController |
| pm_operations | PmOperation | PmOperationController |
| pm_attachments | PmAttachment | PmAttachmentController |
| pm_audit_logs | PmAuditLog | PmAuditLogController |

แต่ละ Model อ่าน/เขียนตารางของตนเอง ส่วน `app/Core/PmITWorkflow.php` ประสาน transaction, row locks, validation และ audit งานที่เกี่ยวข้องหลายตาราง `PmITModel` เป็น persistence helper และ `PmITController` เป็น HTTP helper ไม่มี controller กลางรับคำสั่งทุกชนิด

เส้นทางเดิม `/pm_it_template_group`, `/pm_it_template`, `/pm_it_template_item` ใช้ Controller ตามชื่อเดิม และแสดงหน้าจอ workflow ใหม่ กลุ่มและ Revision ใช้การปิดใช้งาน/retire ส่วนหัวข้อตรวจลบได้เมื่อไม่มีประวัติอ้างอิง

## การใช้ Schema ที่มีอยู่

- ทะเบียนอุปกรณ์จริงคือ `device` ไม่ใช่ `device_it`
- Foreign keys ตามฐานข้อมูล: `eq_device_id`, `eq_device_type_id`, `pm_it_templates_id`, `pm_it_templates_items_id`
- Primary keys บางตารางเป็นพหูพจน์: `pm_record_items_id`, `pm_operations_id`
- Revision ในฐานข้อมูล unique ทั้งตาราง จึงใช้ชื่อไม่ซ้ำ เช่น `PC-R01`, `PRINTER-R01`
- `template_revision_snapshot` รับได้ 20 ตัวอักษร และ `section_snapshot` รับได้ 50 ตัวอักษร จึงตรวจขนาดตั้งแต่สร้างแบบฟอร์ม
- `published_at` ของฐานข้อมูลเป็น NOT NULL จึงเก็บ `1000-01-01 00:00:00` สำหรับ Draft เท่านั้น ไม่แสดงค่านี้ใน UI/Excel และแทนด้วยเวลาจริงเมื่อ Publish
- `expiry_date` เป็น NOT NULL จึงต้องระบุวันสิ้นสุด สามารถสิ้นสุด Published Revision ก่อนเริ่ม Revision ใหม่ได้ โดยไม่แก้ย้อนหลังให้ขัดกับผลตรวจที่มีแล้ว
- `pm_record_items` ไม่มีคอลัมน์ type/options/required/value จึงเก็บ metadata และคำตอบใน `detail` เป็น JSON ที่มี `pm_snapshot_version: 1` ส่วนหัวข้อ หมวด วิธีตรวจ และเกณฑ์ใช้คอลัมน์ snapshot ที่มีอยู่ ผลที่ยังไม่กรอกใช้ `answered: false` และไม่แสดงเป็นผ่าน
- ข้อมูล `detail` เดิมที่เป็นข้อความธรรมดาจะอ่านเป็นผลตรวจแบบ pass/fail; ไม่มีการเดาค่า type/options ของอดีตจาก Template ปัจจุบัน
- `pm_operations` ไม่มี record_item_id จึงเก็บการเชื่อมงานแก้ไขอัตโนมัติใน `pm_it_detail` เป็น JSON ที่มี `pm_operation_version: 1` และ `source_item`
- สถานะ batch มีเพียง draft/scheduled/cancelled หน้าแผนจึงแสดงจำนวนงานที่ปิดแล้วแยกจากสถานะ batch
- แบบฟอร์มผลตรวจใช้ ETag ตรวจการแก้ไขชนกัน โดยไม่เพิ่มคอลัมน์ในฐานข้อมูล

## สิทธิ์และไฟล์

ผู้ดูแลระบบและผู้ใช้แผนก IT ที่ active เข้าโมดูลได้ ผู้ดูแลระบบ/ผู้จัดการ IT จัดการแบบฟอร์ม แผน มอบหมาย ตรวจทาน และอ่าน Audit Log ได้ เจ้าหน้าที่ตรวจได้ตามงานที่มอบหมายหรือรับงานที่ยังไม่มอบหมาย และแก้ได้เฉพาะผลตรวจของตน

ไฟล์หลักฐานเก็บใน `storage/pm_it` ด้วยชื่อสุ่ม อ่านผ่าน controller ที่ตรวจสิทธิ์เท่านั้น โฟลเดอร์มี `.htaccess` ป้องกันการเข้าถึงโดยตรง และ `.gitignore` ไม่ให้ติดไฟล์หลักฐานเข้า Git ขนาดสูงสุดของแอป 10 MB แต่ยังขึ้นกับ `upload_max_filesize` และ `post_max_size` ของ PHP

## Export Excel

- หน้าแต่ละรายการ Export ตามตัวกรองทั้งหมด ไม่จำกัด 50 แถวของหน้าจอ
- ผลตรวจรายเครื่องใช้แบบ IT-F-005 ชีตเดียว รวมข้อมูลเครื่อง ผลตรวจ งานแก้ไข และชื่อไฟล์หลักฐาน หมวดที่มีคำว่า “ความปลอดภัย” หรือ “Safety” จะอยู่ในส่วนความปลอดภัย หมายเลขเครื่องและชื่อผู้ตรวจ/ผู้อนุมัติอ่านจากทะเบียนปัจจุบัน ส่วนหัวข้อและผลตรวจใช้ Snapshot ของงาน
- Export ทั้งโมดูลรวมข้อมูลครบ 10 ตารางใน 10 ชีต สำหรับผู้ดูแลระบบ/ผู้จัดการ IT
- เป็นไฟล์ OOXML `.xlsx` จริง ใช้ PharData ไม่ต้องติดตั้ง Composer package หรือ ZipArchive เพิ่ม
- ค่าที่ผู้ใช้กรอกถูกเขียนเป็น inline text ไม่ทำงานเป็นสูตร Excel
- ไฟล์หลักฐานจริงไม่ถูกฝังลง workbook; ใช้ลิงก์ดาวน์โหลดในหน้าผลตรวจ

## ตรวจสอบ

```powershell
C:/xampp/php/php.exe tests/pm_it_workflow.php --mysql
```

ต้องเชื่อมต่อ MySQL ได้ และบัญชีทดสอบต้องสร้าง/ลบฐานข้อมูลได้ สคริปต์อ่านเฉพาะ SHOW CREATE TABLE จากฐานข้อมูลใช้งาน จากนั้นสร้างฐานข้อมูลชื่อสุ่ม `svp_pm_it_test_...` เติมข้อมูลสมมติ ทดสอบ workflow/controllers/views/Excel/CSRF/rollback แล้วลบฐานข้อมูลทดสอบใน finally ไม่คัดลอกข้อมูลจริงและไม่แก้ Schema จริง

ตัวเลือก `--preview` สร้าง HTML ฟอร์มจากข้อมูลสมมติไว้ที่ `public/assets/pm-it-preview.html` เพื่อใช้ตรวจหน้าจอเท่านั้น อย่าส่งฟอร์มในไฟล์ตัวอย่าง และลบทิ้งหลังตรวจ

ชุด regression เดิมมี route `GET /it-devices` อ้าง `DeviceController::itDevices` ที่ไม่มีอยู่ตั้งแต่ก่อนการเปลี่ยนแปลงนี้ จึงล้มเหลวที่การตรวจ route handler; โมดูลนี้ไม่ได้แก้ส่วนดังกล่าว
