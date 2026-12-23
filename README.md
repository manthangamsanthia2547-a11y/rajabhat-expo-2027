# Rajabhat Expo 2027

เว็บไซต์งาน Rajabhat Expo 2027 เขียนด้วย PHP และ MySQL/MariaDB ไม่ต้อง build และไม่ใช้ Node.js

## เริ่มใช้งานครั้งแรก (Windows + XAMPP)

ต้องมี Git และ XAMPP (ทดสอบแล้วกับ PHP 8.5 และ 8.6 ถ้าเก่ากว่านี้ควรอัปเดต) คำสั่งทั้งหมดรันใน PowerShell

1. ดึงโค้ด

   ```powershell
   git clone https://github.com/manthangamsanthia2547-a11y/rajabhat-expo-2027.git
   cd rajabhat-expo-2027
   ```

2. เปิด XAMPP Control Panel แล้วกด Start ที่ MySQL
3. เปิด phpMyAdmin สร้างฐานข้อมูลชื่อ `rajabhat_expo` เลือก collation `utf8mb4_unicode_ci`
4. สร้างไฟล์ตั้งค่าฐานข้อมูล

   ```powershell
   copy php\config\db.local.example.php php\config\db.local.php
   ```

   เปิด `php\config\db.local.php` แล้วใส่ชื่อผู้ใช้และรหัสผ่าน MySQL ของเครื่องตัวเอง
   (XAMPP ที่เพิ่งติดตั้ง: `user` เป็น `root` และ `pass` เป็น `''`) ไฟล์นี้ไม่ขึ้น Git

5. สร้างตาราง นำเข้าเนื้อหา และสร้างบัญชีแอดมินของตัวเอง

   ```powershell
   C:\xampp\php\php.exe php\database\setup.php
   C:\xampp\php\php.exe php\database\create_admin.php ชื่อผู้ใช้
   ```

6. เปิดเซิร์ฟเวอร์ (ปิดด้วย Ctrl+C)

   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t php
   ```

   - หน้าเว็บ: http://127.0.0.1:8000/
   - หลังบ้าน: http://127.0.0.1:8000/admin/

ข้อมูลที่แก้ในหลังบ้านอยู่ในฐานข้อมูลของแต่ละเครื่อง ไม่ได้ไปกับ Git
ติดตั้งใหม่จะได้กำหนดการของงานปี 2570 จำนวน 16 รายการ ส่วนข่าว วิทยากร และเอกสารยังว่างอยู่ เป็นเรื่องปกติ เพิ่มเองได้จากหลังบ้าน

## โครงสร้าง

| ที่อยู่ | หน้าที่ |
|---|---|
| `php/index.php` | จุดเริ่มของเว็บ เลือกหน้าจาก `?page=` |
| `php/pages/` | HTML ของแต่ละหน้า |
| `php/includes/` | ส่วนหัว ส่วนท้าย และชิ้นส่วนที่ใช้ซ้ำ |
| `php/assets/` | CSS, JavaScript และรูป |
| `php/lib/` | การทำงานเบื้องหลัง เช่น ฐานข้อมูล ตรวจข้อมูล อัปโหลด |
| `php/admin/` | หลังบ้าน |
| `php/database/` | โครงสร้างตารางและสคริปต์ติดตั้ง |
| `php/uploads/` | ไฟล์ที่อัปโหลดจากหลังบ้าน (ไม่ขึ้น Git) |
| `deploy/` | ตัวอย่างการตั้งค่า Nginx สำหรับเซิร์ฟเวอร์จริง |

## ทำงานร่วมกัน

แต่ละคนทำบนแบรนช์ของตัวเอง ห้าม push เข้า `main` ตรง ๆ และห้ามใช้ `git push --force`
ใครดูแลไฟล์ไหน ดูที่ [AGENTS.md](AGENTS.md)

เริ่มงานใหม่:

```powershell
git fetch origin
git switch -c feature/registration --no-track origin/main
```

ส่งงาน แล้วเปิด Pull Request บน GitHub:

```powershell
git add -A
git commit -m "บอกสั้น ๆ ว่าทำอะไร"
git push -u origin feature/registration
```

ดึงงานล่าสุดของคนอื่นมารวม (commit งานตัวเองก่อน):

```powershell
git pull --no-rebase --no-edit origin main
```

ถ้าขึ้น `CONFLICT` ให้พิมพ์ `git merge --abort` แล้วคุยกับเจ้าของไฟล์นั้นก่อน

## งานลงทะเบียน

ตอนนี้มีแค่หน้าฟอร์ม กดยืนยันแล้วแสดงสรุปกลับมา แต่ยังไม่บันทึกลงฐานข้อมูล

| ไฟล์ที่มีแล้ว | หน้าที่ |
|---|---|
| `php/pages/register.php` | เลือกประเภทการลงทะเบียน |
| `php/pages/register_form.php` | ฟอร์มรายบุคคล ผู้ประกวด และผู้จัดบูธ |
| `php/pages/register_group_form.php` | ฟอร์มแบบกลุ่ม |
| `php/pages/register_success.php` | หน้าสรุปหลังกดยืนยัน |
| `php/assets/js/register-form.js` | ตรวจช่องกรอกและกล่องยืนยัน |
| `php/assets/js/register-group.js` | เพิ่ม/ลบรายชื่อสมาชิกกลุ่ม |

สิ่งที่ยังไม่มี:

- ตารางเก็บผู้ลงทะเบียนและสมาชิกกลุ่ม
- โค้ดฝั่งเซิร์ฟเวอร์ที่ตรวจข้อมูลและบันทึก
- หน้ารายชื่อผู้ลงทะเบียนในหลังบ้าน (เมนู "ลงทะเบียน" ที่มีอยู่ใช้แก้การ์ดประเภทบนหน้าเว็บเท่านั้น)
- วันงานในฟอร์มยังเขียนไว้ในโค้ด ไม่ได้ดึงจากหน้าตั้งค่าเว็บไซต์

ดูแบบอย่างได้จากฟอร์มติดต่อ ซึ่งบันทึกลงฐานข้อมูลจริงและกันสแปมครบแล้ว: `php/lib/contact.php`, `php/pages/contact.php` และส่วนที่เรียก `contact_submit()` ใน `php/index.php`
