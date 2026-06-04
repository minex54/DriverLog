# Quick Migration Steps - Alliance Insurance Driver Tracking System

## 🚀 Fast Track Migration (30 minutes)

### On Current Machine (Source)

#### Step 1: Backup Database (5 minutes)
1. **Option A - Automated Script:**
   - Double-click `backup_database.bat`
   - Enter MySQL password when prompted (usually just press Enter for XAMPP)
   - Backup will be saved in `backups/` folder

2. **Option B - Manual phpMyAdmin:**
   - Go to `http://localhost/phpmyadmin`
   - Select `driver_tracking` database
   - Click **Export** → **Quick** → **Go**
   - Save the downloaded SQL file

#### Step 2: Package Files (2 minutes)
1. Copy entire `DriverLog` folder to USB/cloud storage
2. Include the database backup file

### On New Machine (Target)

#### Step 3: Install XAMPP (10 minutes)
1. Download from [apachefriends.org](https://www.apachefriends.org/)
2. Install to `C:\xampp`
3. Start Apache and MySQL services

#### Step 4: Deploy System (8 minutes)
1. Copy `DriverLog` folder to `C:\xampp\htdocs\`
2. Go to `http://localhost/phpmyadmin`
3. Create database: `driver_tracking`
4. Import your backup SQL file
5. Test access: `http://localhost/DriverLog`

#### Step 5: Verify (5 minutes)
- Login with: admin / admin123
- Check dashboard loads
- Verify driver data is present
- Test adding a trip

## ✅ Success Indicators
- Dashboard displays with corporate branding
- All drivers show correct status
- Trip history is intact
- Reports generate properly
- Login/logout works

## 🆘 Quick Fixes

**Can't connect to database?**
- Check MySQL is running in XAMPP
- Verify `config.php` has correct settings

**Login not working?**
- Clear browser cache
- Check database imported correctly

**Missing corporate branding?**
- Ensure `assets/` folder copied completely

## 📞 Need Help?
Refer to the complete `MIGRATION_GUIDE.md` for detailed troubleshooting.
