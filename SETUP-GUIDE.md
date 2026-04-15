# AlveeMods Admin Panel - Setup & Troubleshooting Guide

## 🔐 Admin Login Credentials

**Default Admin Account:**
- Email: `admin@alveemods.net`
- Password: `Admin@2026`

## 🚀 Quick Start

### 1. Access Admin Panel
- Login Page: `https://yourdomain.com/admin/login.php`
- Dashboard: `https://yourdomain.com/admin/dashboard.php`

### 2. First Time Setup
If you need to initialize the database:
```
Visit: /database/init-mysql.php
```
This will create all necessary tables and the default admin account.

## 🔧 Troubleshooting

### Problem: Forgot Admin Password

**Solution 1 - Use Password Reset Page:**
```
Visit: /admin/reset-password.php
Enter your email and new password
```

**Solution 2 - Use Database Repair Script:**
```
Visit: /database/repair-database.php?reset_password=true&new_password=YourNewPassword

Example:
/database/repair-database.php?reset_password=true&new_password=Admin2026
```

**Solution 3 - Direct Database Query (if you have phpMyAdmin access):**
```sql
UPDATE users 
SET password = '$2y$12$your_hashed_password_here' 
WHERE email = 'admin@alveemods.net';
```

### Problem: Database Errors When Downloading Apps

**Common Causes:**
1. Missing `download_logs` table columns
2. Database connection issues
3. Wrong table structure

**Solution - Repair Database:**
```
Visit: /database/repair-database.php?repair=true
```

This will:
- Create any missing tables
- Fix table structures
- Ensure all columns exist
- Show current database status

### Problem: Apps Upload But Won't Download

**Solution:**
1. Check if APK file exists in `/uploads/` folder
2. Verify file permissions (should be 755 for folders, 644 for files)
3. Check database repair script for errors
4. Verify the `apk_url` field in the database contains correct path

**File Upload Locations:**
- APK files: `/uploads/appname_timestamp.apk`
- Images: `/uploads/imagename_timestamp.jpg|png`
- Banners: `/uploads/bannername_timestamp.jpg|png`

## 📊 Database Structure

### Users Table
- Stores admin/moderator accounts
- Password is hashed with bcrypt
- Roles: `admin`, `moderator`, `user`

### Apps Table
- Stores all app information
- Downloads are tracked automatically
- Featured apps show on homepage

### Download Logs Table
- Tracks each download
- Records IP, country, region, device
- Used for analytics

## 🛠️ Admin Panel Features

### Managing Apps
1. Go to **Apps** tab
2. Click **Add New App**
3. Fill in app details
4. Upload APK and icon
5. Save

### Managing Banners
1. Go to **Banners** tab
2. Click **Add Banner**
3. Upload image
4. Set title and link
5. Save

### Viewing Analytics
- **Analytics** tab shows:
  - Top apps by downloads
  - Category statistics
  - Recent downloads
  
- **Geo Analytics** tab shows:
  - Downloads by country
  - Regional distribution
  - Device types

## 🔒 Security Best Practices

1. **Change Default Password Immediately**
   ```
   Visit: /admin/reset-password.php
   Enter: admin@alveemods.net
   Set new strong password
   ```

2. **Use Strong Passwords**
   - Minimum 8 characters
   - Mix of uppercase, lowercase, numbers, symbols
   - Example: `MyStr0ng!Pass2026`

3. **Limit Admin Access**
   - Only create admin accounts for trusted users
   - Use moderator role for limited access

4. **Regular Backups**
   - Backup database regularly
   - Keep copies of uploaded APK files

## 🐛 Common Errors & Fixes

### Error: "Database connection failed"
**Fix:** Check database credentials in `/config.php`
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'u684912024_alvee');
define('DB_USER', 'u684912024_alveehasan');
define('DB_PASS', 'your_password_here');
```

### Error: "Table doesn't exist"
**Fix:** Run database initialization
```
Visit: /database/init-mysql.php
OR
Visit: /database/repair-database.php?repair=true
```

### Error: "Session expired" / Keeps logging out
**Fix:** Check session settings in `/config.php`
```php
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
```

### Error: "File upload failed"
**Fix:** 
1. Check folder permissions: `chmod 755 /uploads/`
2. Verify PHP settings in your hosting control panel:
   - `upload_max_filesize`: 500M
   - `post_max_size`: 550M
   - `memory_limit`: 256M

### Error: "Invalid CSRF token"
**Fix:** Clear browser cookies and refresh the page

## 📞 Need More Help?

### Check Database Status
```
Visit: /database/repair-database.php
```

This will show:
- ✅ Database connection status
- ✅ Existing tables
- ✅ Number of apps
- ✅ Number of downloads
- ✅ Admin account status

### Database Initialization
```
Visit: /database/init-mysql.php
```

Creates sample data including:
- Default admin account
- Sample apps (WhatsApp, Telegram, Instagram, etc.)
- Sample banners
- Sample sections

## 📝 Maintenance

### Clear Old Download Logs (Optional)
```sql
DELETE FROM download_logs 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

### Check Disk Space
Monitor the `/uploads/` folder size regularly

### Update App Download Counts
Download counts are automatically updated when users download apps

---

## 🎯 Quick Reference

| Task | URL |
|------|-----|
| Admin Login | `/admin/login.php` |
| Dashboard | `/admin/dashboard.php` |
| Reset Password | `/admin/reset-password.php` |
| Database Init | `/database/init-mysql.php` |
| Database Repair | `/database/repair-database.php?repair=true` |
| Reset Admin Pass | `/database/repair-database.php?reset_password=true&new_password=NewPass123` |

---

**Remember:** Always keep your admin credentials secure and change the default password after first login!
