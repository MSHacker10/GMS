### Step 1: Files Copy Karein (XAMPP mein)
1. Desktop par **"New folder"** ko copy karein.
2. `C:\xampp\htdocs\` mein paste karein.
3. Folder ka naam change karke **`gas-cylinder`** rakh dein.

### Step 2: Database Setup (1-Click Fix)
1. Browser mein ye URL open karein:
   **`http://localhost/gas-cylinder/fix_db.php`**
2. Page par "✅" messages dikhengi. Jab "Setup Complete" aaye, to kaam ho gaya!
3. Isse bina phpMyAdmin khele database automatically ban jayega.

### Step 3: Login Karein
1. Browser mein: `http://localhost/gas-cylinder/`
2. **Username**: `admin`
3. **Password**: `admin123`


---

## 🔧 Agar Script Kaam Na Kare (Manual Method)

### Method 1: Files Copy Karein
```
1. "New folder" ko copy karein
2. Paste karein: C:\xampp\htdocs\
3. Rename karein: "gas-cylinder"
```

### Method 2: Database Setup
```
1. Browser mein jaayein: http://localhost/phpmyadmin
2. "New" click karein
3. Database name: gas_cylinder_db
4. "Create" click karein
5. "Import" tab par jaayein
6. File choose karein: C:\xampp\htdocs\gas-cylinder\database_schema.sql
7. "Go" click karein
```

### Method 3: Application Open Karein
```
Browser mein jaayein: http://localhost/gas-cylinder/
Login: admin / admin123
```

---

## ✅ Kaam Ho Gaya?

Agar login page dikh raha hai aur login ho gaye, to **setup complete**! 🎉

### Pehla Test:
1. Dashboard par jaayein
2. "Delivery/Pickup" par click karein
3. Ek test entry add karein
4. Dashboard par wapas jaayein - stock update hona chahiye!

---

## 🆘 Problems?

**XAMPP start nahi ho raha?**
- XAMPP Control Panel kholein
- Apache aur MySQL ko "Start" karein
- Dono green hone chahiye

**Database import error?**
- MySQL running hai? (XAMPP Control Panel check karein)
- Database name sahi hai? (gas_cylinder_db)

**Blank page aa raha hai?**
- Apache running hai?
- URL sahi hai? http://localhost/gas-cylinder/
- Files sahi jagah copy hui? C:\xampp\htdocs\gas-cylinder\

**Login nahi ho raha?**
- Database import hua?
- Username: admin (lowercase)
- Password: admin123

---

## 📱 Mobile Se Access

Same WiFi par:
1. CMD mein type karein: `ipconfig`
2. IPv4 Address dekho (example: 192.168.1.5)
3. Mobile browser mein: `http://192.168.1.5/gas-cylinder/`

---

**Need Help?** Check README.md for detailed documentation!
