<?php
declare(strict_types=1);

/**
 * คัดลอกไฟล์นี้เป็น oauth.local.php แล้วแทนค่าตัวอย่างด้วย credentials จริง
 * oauth.local.php ถูก ignore โดย Git และห้าม commit client_secret
 *
 * Callback URI ต้องตรงกับ URL ที่เปิดเว็บทุกตัวอักษร และต้องลงทะเบียนใน Google/Azure:
 * Local XAMPP: http://localhost/rajabhat-expo-2027-team/php/index.php?page=register-oauth&provider=google
 *              http://localhost/rajabhat-expo-2027-team/php/index.php?page=register-oauth&provider=microsoft
 * สำหรับ production ให้เปลี่ยน host/path เป็น HTTPS URL จริงของเว็บไซต์
 */
return [
    'google' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect_uri' => 'http://localhost/rajabhat-expo-2027-team/php/index.php?page=register-oauth&provider=google',
    ],
    'microsoft' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect_uri' => 'http://localhost/rajabhat-expo-2027-team/php/index.php?page=register-oauth&provider=microsoft',
        'tenant' => 'common',
    ],
];
